<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class SavanaNoOrdersAlert extends Mailable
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
        return $this->view('emails.savana_no_orders_alert')
                    ->subject('⚠️ ALERT: No Orders from SAVANA Client in Last Hour - ' . date('Y-m-d H:i:s'))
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
}
