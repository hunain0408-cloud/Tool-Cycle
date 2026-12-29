<?php

namespace App\Security;

use Illuminate\Support\Facades\Cache;

// Six-digit email codes. A code works once, expires, and is cancelled after too many wrong attempts.
class OtpCode
{
    public const MAX_ATTEMPTS = 5;

    public static function issue(string $purpose, string $key, int $minutes = 30): string
    {
        $code = (string) random_int(100000, 999999);
        $expires = now()->addMinutes($minutes);
        Cache::put("otp:{$purpose}:{$key}", $code, $expires);
        Cache::put("otp:{$purpose}:{$key}:attempts", 0, $expires);

        return $code;
    }

    public static function verify(string $purpose, string $key, string $code): bool
    {
        $cacheKey = "otp:{$purpose}:{$key}";
        $stored = Cache::get($cacheKey);
        if (! is_string($stored)) {
            return false;
        }

        // The attempt is counted before the comparison, so parallel guesses cannot skip the limit.
        $attempt = (int) Cache::increment("{$cacheKey}:attempts");
        $correct = $attempt <= self::MAX_ATTEMPTS && hash_equals($stored, trim($code));

        if ($correct || $attempt >= self::MAX_ATTEMPTS) {
            Cache::forget($cacheKey);
            Cache::forget("{$cacheKey}:attempts");
        }

        return $correct;
    }
}
