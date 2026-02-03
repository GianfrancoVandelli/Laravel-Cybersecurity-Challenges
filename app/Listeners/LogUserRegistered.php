<?php

namespace App\Listeners;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Auth\Events\Registered; 
use Illuminate\Support\Facades\Log;

class LogUserRegistered
{
    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(Registered $event) { 
        Log::notice('New user registered', [ 'user_id' => $event->user->id, 'email' => $event->user->email, 'time' => now() ]); }
}
