<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

use App\ReadyToPickup;
use Carbon\Carbon;
use Mail;

class DoPickup extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:dopickup';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This Command will mark shipment for pickup';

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
        $cons = ReadyToPickup::where('notified', 0)->get();
        $data["email"] = "it@asnmcare.com";
        $data["data"] = $cons;
        if (count($cons)) {
            Mail::send('do_pickup', $data, function ($message) use ($data) {
                $message->to($data["email"], $data["email"])
                    ->cc(['i.farazkhan@gmail.com'])
                    ->subject("Do Pickup");
            });

            foreach ($cons as $con) {
                $dataUpdate = ReadyToPickup::where('id', $con->id)
                    ->update([
                        'notified' => 1
                    ]);
            }

            dd("mail sent");
        }
    }
}
