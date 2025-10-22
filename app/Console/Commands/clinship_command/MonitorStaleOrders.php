<?php

namespace App\Console\Commands\clinship_command;

use Illuminate\Console\Command;
use App\Order;
use Carbon\Carbon;
use Mail;
use DB;

class MonitorStaleOrders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'orders:monitor-stale';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Monitor orders where mapped_status has not been updated in the last 12 hours';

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
        $this->info('Starting stale orders monitoring...');
        $this->info('Current time: ' . Carbon::now()->format('Y-m-d H:i:s'));
        $this->info('Checking for orders not updated since: ' . Carbon::now()->subHours(12)->format('Y-m-d H:i:s'));

        // Define excluded statuses
        $excludedStatuses = ['Delivered', 'RTO Delivered', 'Lost', 'Order Cancelled'];

        // FIXED: Use updated_at (timestamp) instead of last_updated_on (date only)
        // Get orders where mapped_status hasn't been updated in 12 hours
        $staleOrders = Order::whereNotIn('mapped_status', $excludedStatuses)
            ->where('delivery_partner', 'like', 'Amazon Shipping')
            ->where('updated_at', '<=', Carbon::now()->subHours(12))
            ->where('order_id', 'NOT LIKE', '%test%') // Exclude orders with "test" in order_id
            ->whereNotNull('delivery_partner_awb') // Exclude orders with null delivery_partner_awb
            ->where('delivery_partner_awb', '!=', '') // Exclude orders with blank delivery_partner_awb
            ->orderBy('updated_at', 'asc')
            ->get([
                'id',
                'awb',
                'delivery_partner',
                'delivery_partner_awb',
                'mapped_status',
                'remarks',
                'no_of_attempts',
                'consignee',
                'destination_city',
                'pincode',
                'intransit_on',
                'updated_at'
            ]);

        if ($staleOrders->isEmpty()) {
            $this->info('No stale orders found.');
            return;
        }

        $this->info('Found ' . $staleOrders->count() . ' stale orders.');

        // Group orders by delivery partner for better reporting
        $groupedOrders = $staleOrders->groupBy('delivery_partner');

        // Prepare email data
        $data = [
            'report_time' => Carbon::now()->format('Y-m-d H:i:s'),
            'total_stale_orders' => $staleOrders->count(),
            'grouped_orders' => []
        ];

        foreach ($groupedOrders as $partner => $orders) {
            $orderData = [];
            foreach ($orders as $order) {
                // FIXED: Use updated_at timestamp for accurate hour calculation
                $hoursSinceUpdate = Carbon::parse($order->updated_at)->diffInHours(Carbon::now());
                $orderData[] = [
                    'Order ID' => $order->id,
                    'Clinship AWB' => $order->awb,
                    'Partner AWB' => $order->delivery_partner_awb,
                    'Last Updated' => Carbon::parse($order->updated_at)->format('Y-m-d H:i:s'),
                    'Pickup Date' => $order->intransit_on,
                    'Current Status' => $order->mapped_status,
                    'Remarks' => $order->remarks,
                    'Attempts' => $order->no_of_attempts,
                    'Consignee' => $order->consignee,
                    'City' => $order->destination_city,
                    'Pincode' => $order->pincode,
                    'Hours Stale' => $hoursSinceUpdate
                ];
            }

            $data['grouped_orders'][] = [
                'partner' => $partner ?: 'Unknown',
                'count' => count($orders),
                'orders' => $orderData
            ];
        }

        // Send email report
        try {
            Mail::send('emails.stale_orders_report', $data, function($message) use ($data) {
                $message->to(['it@asnmcare.com'])
                    // ->cc(['i.farazkhan@gmail.com'])
                    ->subject('Stale Orders Report - ' . $data['total_stale_orders'] . ' Orders Pending Updates');
            });

            $this->info('Stale orders report email sent successfully.');

        } catch (\Exception $e) {
            $this->error('Failed to send stale orders report email: ' . $e->getMessage());
        }

        // Log summary to database for tracking
        try {
            DB::table('stale_order_reports')->insert([
                'total_orders' => $data['total_stale_orders'],
                'report_data' => json_encode($data),
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now()
            ]);

            $this->info('Report data logged to database successfully.');

        } catch (\Exception $e) {
            $this->error('Failed to log report data to database: ' . $e->getMessage());
        }
    }
}