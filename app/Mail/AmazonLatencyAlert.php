<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class AmazonLatencyAlert extends Mailable
{
    use SerializesModels;

    public $alertData;

    /**
     * Create a new message instance.
     *
     * @param array $alertData
     */
    public function __construct($alertData)
    {
        $this->alertData = $alertData;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        $status = $this->alertData['summary']['overall_status'];
        $emoji = $this->getStatusEmoji($status);

        return $this->view('emails.amazon_latency_alert')
                    ->subject("{$emoji} Amazon API Latency Alert - {$status} - " . date('Y-m-d H:i:s'))
                    ->cc([
                        'jyotsna.saxena@asnmcare.com',
                        'vivek.jadon@asnmcare.com',
                        'piyush@asnmcare.com',
                        'riteshsr@asnmcare.com',
                        'shivichan95@gmail.com'
                    ])
                    ->with([
                        'alertData' => $this->alertData
                    ]);
    }

    /**
     * Get emoji based on status
     *
     * @param string $status
     * @return string
     */
    private function getStatusEmoji($status)
    {
        switch ($status) {
            case 'critical':
                return '🔴';
            case 'error':
                return '❌';
            case 'warning':
                return '⚠️';
            default:
                return 'ℹ️';
        }
    }
}
