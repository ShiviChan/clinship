<?php

namespace App\Console\Commands\clinship_command;

use Illuminate\Console\Command;
use App\Order;
use App\OrderUpdate;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class FindIncorrectAttempts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'orders:find-incorrect-attempts {--output=console : Output format: console, csv, or sql}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Find orders with incorrect no_of_attempts, attempt dates, and remarks';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        $outputFormat = $this->option('output');
        $this->info('Analyzing orders for incorrect attempt data...');

        $issues = [];

        // Issue 1: no_of_attempts doesn't match actual Undelivered/Delivered count in order_updates
        $this->info('🔍 Checking: no_of_attempts vs actual Undelivered/Delivered events...');
        $actualAttemptsMismatch = $this->findActualAttemptsMismatch();
        if (!empty($actualAttemptsMismatch)) {
            $issues['actual_attempts_mismatch'] = $actualAttemptsMismatch;
        }

        // Issue 2: Attempt dates are set but no_of_attempts is 0 or null
        $this->info('🔍 Checking: Attempt dates exist but no_of_attempts is 0/null...');
        $attemptDatesWithoutCount = $this->findAttemptDatesWithoutCount();
        if (!empty($attemptDatesWithoutCount)) {
            $issues['attempt_dates_without_count'] = $attemptDatesWithoutCount;
        }

        // Issue 3: no_of_attempts > 0 but no attempt dates are set
        $this->info('🔍 Checking: no_of_attempts > 0 but no attempt dates...');
        $countWithoutDates = $this->findCountWithoutDates();
        if (!empty($countWithoutDates)) {
            $issues['count_without_dates'] = $countWithoutDates;
        }

        // Issue 4: Attempt dates are out of sequence (e.g., second_attempt_date exists but first_attempt_date is null)
        $this->info('🔍 Checking: Attempt dates out of sequence...');
        $datesOutOfSequence = $this->findDatesOutOfSequence();
        if (!empty($datesOutOfSequence)) {
            $issues['dates_out_of_sequence'] = $datesOutOfSequence;
        }

        // Issue 5: no_of_attempts doesn't match the number of attempt dates set
        $this->info('🔍 Checking: no_of_attempts vs number of attempt dates...');
        $countVsDates = $this->findCountVsDates();
        if (!empty($countVsDates)) {
            $issues['count_vs_dates'] = $countVsDates;
        }

        // Output results
        $this->displayResults($issues, $outputFormat);

        return 0;
    }

    private function findActualAttemptsMismatch()
    {
        $sql = "
            SELECT
                o.id,
                o.delivery_partner_awb,
                o.no_of_attempts,
                (SELECT COUNT(*)
                 FROM order_updates ou
                 WHERE ou.order_id = o.id
                 AND ou.current_status IN ('Undelivered', 'Delivered')
                ) as actual_attempts,
                o.current_status
            FROM orders o
            WHERE o.no_of_attempts != (
                SELECT COUNT(*)
                FROM order_updates ou
                WHERE ou.order_id = o.id
                AND ou.current_status IN ('Undelivered', 'Delivered')
            )
            AND o.delivery_partner = 'Amazon Shipping'
            ORDER BY o.id
        ";

        return DB::select($sql);
    }

    private function findAttemptDatesWithoutCount()
    {
        return Order::where('delivery_partner', 'Amazon Shipping')
            ->where(function($query) {
                $query->whereNull('no_of_attempts')
                      ->orWhere('no_of_attempts', 0);
            })
            ->where(function($query) {
                $query->whereNotNull('first_attempt_date')
                      ->orWhereNotNull('second_attempt_date')
                      ->orWhereNotNull('third_attempt_date');
            })
            ->select('id', 'delivery_partner_awb', 'no_of_attempts', 'first_attempt_date', 'second_attempt_date', 'third_attempt_date', 'current_status')
            ->get()
            ->toArray();
    }

    private function findCountWithoutDates()
    {
        return Order::where('delivery_partner', 'Amazon Shipping')
            ->where('no_of_attempts', '>', 0)
            ->whereNull('first_attempt_date')
            ->whereNull('second_attempt_date')
            ->whereNull('third_attempt_date')
            ->select('id', 'delivery_partner_awb', 'no_of_attempts', 'first_attempt_date', 'second_attempt_date', 'third_attempt_date', 'current_status')
            ->get()
            ->toArray();
    }

    private function findDatesOutOfSequence()
    {
        return Order::where('delivery_partner', 'Amazon Shipping')
            ->where(function($query) {
                // second_attempt_date exists but first_attempt_date is null
                $query->whereNotNull('second_attempt_date')
                      ->whereNull('first_attempt_date');
            })
            ->orWhere(function($query) {
                // third_attempt_date exists but second_attempt_date is null
                $query->whereNotNull('third_attempt_date')
                      ->whereNull('second_attempt_date');
            })
            ->orWhere(function($query) {
                // third_attempt_date exists but first_attempt_date is null
                $query->whereNotNull('third_attempt_date')
                      ->whereNull('first_attempt_date');
            })
            ->select('id', 'delivery_partner_awb', 'no_of_attempts', 'first_attempt_date', 'second_attempt_date', 'third_attempt_date', 'current_status')
            ->get()
            ->toArray();
    }

    private function findCountVsDates()
    {
        $sql = "
            SELECT
                id,
                delivery_partner_awb,
                no_of_attempts,
                first_attempt_date,
                second_attempt_date,
                third_attempt_date,
                current_status,
                (CASE WHEN first_attempt_date IS NOT NULL THEN 1 ELSE 0 END +
                 CASE WHEN second_attempt_date IS NOT NULL THEN 1 ELSE 0 END +
                 CASE WHEN third_attempt_date IS NOT NULL THEN 1 ELSE 0 END) as date_count
            FROM orders
            WHERE delivery_partner = 'Amazon Shipping'
            AND no_of_attempts != (
                CASE WHEN first_attempt_date IS NOT NULL THEN 1 ELSE 0 END +
                CASE WHEN second_attempt_date IS NOT NULL THEN 1 ELSE 0 END +
                CASE WHEN third_attempt_date IS NOT NULL THEN 1 ELSE 0 END
            )
            ORDER BY id
        ";

        return DB::select($sql);
    }

    private function displayResults($issues, $outputFormat)
    {
        $totalIssues = 0;
        foreach ($issues as $category => $records) {
            $totalIssues += count($records);
        }

        if ($totalIssues === 0) {
            $this->info('✅ No inconsistencies found! All attempt data appears correct.');
            return;
        }

        $this->error("❌ Found {$totalIssues} records with incorrect attempt data:");

        foreach ($issues as $category => $records) {
            $count = count($records);
            $this->warn("\n📋 " . ucwords(str_replace('_', ' ', $category)) . ": {$count} records");

            if ($outputFormat === 'console') {
                foreach (array_slice($records, 0, 5) as $record) {
                    if (is_object($record)) {
                        $this->line("   AWB: {$record->delivery_partner_awb} | Attempts: {$record->no_of_attempts} | Status: {$record->current_status}");
                    } else {
                        $this->line("   AWB: {$record['delivery_partner_awb']} | Attempts: {$record['no_of_attempts']} | Status: {$record['current_status']}");
                    }
                }
                if ($count > 5) {
                    $this->line("   ... and " . ($count - 5) . " more records");
                }
            }
        }

        if ($outputFormat === 'csv') {
            $this->exportToCsv($issues);
        } elseif ($outputFormat === 'sql') {
            $this->generateSqlQueries($issues);
        }

        // Show AWB list for easy copying
        $allAwbs = [];
        foreach ($issues as $records) {
            foreach ($records as $record) {
                if (is_object($record)) {
                    $allAwbs[] = $record->delivery_partner_awb;
                } else {
                    $allAwbs[] = $record['delivery_partner_awb'];
                }
            }
        }

        $uniqueAwbs = array_unique($allAwbs);
        $this->info("\n📋 UNIQUE AWBs WITH ISSUES (" . count($uniqueAwbs) . " total):");
        $this->line("'" . implode("','", array_slice($uniqueAwbs, 0, 50)) . "'");
        if (count($uniqueAwbs) > 50) {
            $this->line("... and " . (count($uniqueAwbs) - 50) . " more AWBs");
        }
    }

    private function exportToCsv($issues)
    {
        $filename = 'incorrect_attempts_' . date('Y-m-d_H-i-s') . '.csv';
        $filepath = storage_path('logs/' . $filename);

        $handle = fopen($filepath, 'w');
        fputcsv($handle, ['AWB', 'Issue Type', 'Current no_of_attempts', 'First Attempt Date', 'Second Attempt Date', 'Third Attempt Date', 'Current Status']);

        foreach ($issues as $category => $records) {
            foreach ($records as $record) {
                if (is_object($record)) {
                    fputcsv($handle, [
                        $record->delivery_partner_awb,
                        $category,
                        $record->no_of_attempts,
                        $record->first_attempt_date ?? '',
                        $record->second_attempt_date ?? '',
                        $record->third_attempt_date ?? '',
                        $record->current_status
                    ]);
                } else {
                    fputcsv($handle, [
                        $record['delivery_partner_awb'],
                        $category,
                        $record['no_of_attempts'],
                        $record['first_attempt_date'] ?? '',
                        $record['second_attempt_date'] ?? '',
                        $record['third_attempt_date'] ?? '',
                        $record['current_status']
                    ]);
                }
            }
        }

        fclose($handle);
        $this->info("\n💾 Results exported to: {$filepath}");
    }

    private function generateSqlQueries($issues)
    {
        $this->info("\n📝 SQL QUERIES TO INVESTIGATE ISSUES:");

        foreach ($issues as $category => $records) {
            if (empty($records)) continue;

            $awbs = [];
            foreach ($records as $record) {
                if (is_object($record)) {
                    $awbs[] = $record->delivery_partner_awb;
                } else {
                    $awbs[] = $record['delivery_partner_awb'];
                }
            }

            $awbList = "'" . implode("','", $awbs) . "'";
            $this->warn("\n-- {$category} (" . count($records) . " records)");
            $this->line("SELECT delivery_partner_awb, no_of_attempts, first_attempt_date, second_attempt_date, third_attempt_date, current_status");
            $this->line("FROM orders");
            $this->line("WHERE delivery_partner_awb IN ({$awbList});");
        }
    }
}