<?php

namespace App\Security;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;

class NotTemporaryEmail implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $domain = Str::lower(Str::afterLast((string) $value, '@'));

        foreach (config('toolcycle.blocked_email_domains') as $blocked) {
            if ($domain === $blocked || Str::endsWith($domain, '.'.$blocked)) {
                $fail('Temporary email addresses are not allowed. Please use your real email.');

                return;
            }
        }
    }
}
