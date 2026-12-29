<?php

namespace App\Security;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

// Requests allowed per minute, counted separately for each user, or for each IP address of a guest.
// Routes use a limit by its name, for example ->middleware('throttle:checkout').
class RateLimits
{
    private const PER_MINUTE = [
        'register' => 10,
        'password-email' => 5,
        'code' => 6,
        'password' => 10,
        'checkout' => 6,
        'chat' => 30,
        'listing' => 15,
        'contact' => 5,
        'assistant' => 20,
    ];

    public static function register(): void
    {
        foreach (self::PER_MINUTE as $name => $limit) {
            RateLimiter::for($name, fn (Request $request) => Limit::perMinute($limit)->by($request->user()?->id ?: $request->ip()));
        }
    }
}
