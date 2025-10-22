<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class MySqlConnectionAlert extends Mailable
{
    use SerializesModels;

    public $errorData;

    /**
     * Create a new message instance.
     *
     * @param array $errorData
     */
    public function __construct($errorData)
    {
        $this->errorData = $errorData;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->view('emails.mysql_connection_alert')
                    ->subject('🚨 CRITICAL: MySQL Connection Error - ' . $this->errorData['method'] . ' - ' . date('Y-m-d H:i:s'))
                    ->cc([
                        'jyotsna.saxena@asnmcare.com',
                        'vivek.jadon@asnmcare.com',
                        'piyush@asnmcare.com',
                        'riteshsr@asnmcare.com',
                        'shivichan95@gmail.com'
                    ])
                    ->with([
                        'errorData' => $this->errorData
                    ]);
    }
}
