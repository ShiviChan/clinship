<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ApiErrorAlert extends Mailable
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
        return $this->view('emails.api_error_alert')
                    ->subject('🚨 URGENT: External API Error - ' . $this->errorData['api_name'] . ' - ' . date('Y-m-d H:i:s'))
                    ->with([
                        'errorData' => $this->errorData
                    ]);
    }
}