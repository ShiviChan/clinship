<?php

namespace App\Listeners;

use App\Events\hubEvent;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;

class hubEventListener
{
    /**
     * Create the event listener.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     *
     * @param  hubEvent  $event
     * @return void
     */
    public function handle(hubEvent $event)
    {
        //
    }
}
