<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Schema;

class RecordLastLogin
{
    public function handle(Login $event): void
    {
        $user = $event->user;

        if ($user && Schema::hasColumn('users', 'last_login_at')) {
            $user->forceFill(['last_login_at' => now()])->saveQuietly();
        }
    }
}
