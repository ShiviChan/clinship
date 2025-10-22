<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Http\Controllers\WebserviceController;

class TestAddressSplit extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test:address-split {address? : Address to test}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test address splitting logic for Amazon API';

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
        $testAddress = $this->argument('address') ?: 'Indospace Logistics Park Farukhnagar B300 Part A Village Dadri Toe Hadbast No 273 Tehsil Badli District Jhajjar Haryana';

        $this->info('Testing address splitting logic...');
        $this->info('Original address: ' . $testAddress);
        $this->info('Length: ' . strlen($testAddress) . ' characters');
        $this->line('');

        // Create controller instance to access the method
        $controller = new WebserviceController(app(\EllipseSynergie\ApiResponse\Contracts\Response::class));
        
        // Use reflection to access private method
        $reflection = new \ReflectionClass($controller);
        $method = $reflection->getMethod('splitAddress');
        $method->setAccessible(true);
        
        $splitResult = $method->invoke($controller, $testAddress);

        $this->info('Split results:');
        for ($i = 0; $i < 3; $i++) {
            $lineNum = $i + 1;
            $content = $splitResult[$i];
            $length = strlen($content);
            
            if (!empty($content)) {
                $this->line("Line {$lineNum} ({$length} chars): {$content}");
            } else {
                $this->comment("Line {$lineNum}: [empty]");
            }
        }

        $this->line('');
        
        // Validation
        $totalProcessed = strlen(implode(' ', array_filter($splitResult)));
        $hasLongLines = false;
        
        foreach ($splitResult as $line) {
            if (strlen($line) > 60) {
                $hasLongLines = true;
                $this->error("❌ Line exceeds 60 characters: " . strlen($line) . " chars");
            }
        }
        
        if (!$hasLongLines) {
            $this->info("✅ All lines are within 60 character limit");
        }
        
        if (empty(array_filter($splitResult))) {
            $this->error("❌ All lines are empty - splitting failed");
        } else {
            $this->info("✅ Address split successfully");
        }

        return 0;
    }
}