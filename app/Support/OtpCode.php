<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

class OtpCode
{
    public static function issue(string $purpose, string $key): string
    {
        $code = (string) random_int(100000, 999999);
        Cache::put("otp:{$purpose}:{$key}", $code, now()->addMinutes(30));

        return $code;
    }

    public static function verify(string $purpose, string $key, string $code): bool
    {
        $cacheKey = "otp:{$purpose}:{$key}";
        $stored = Cache::get($cacheKey);

        if (! is_string($stored) || ! hash_equals($stored, trim($code))) {
            return false;
        }

        Cache::forget($cacheKey);

        return true;
    }
}
