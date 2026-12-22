<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Accepts local and international numbers. Arabic digits are converted by the ConvertArabicDigits middleware. */
class PhoneNumber implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $digits = preg_replace('/\D/', '', (string) $value);
        if (! preg_match('/^\+?[\d\s()-]{8,32}$/', (string) $value) || strlen($digits) < 8 || strlen($digits) > 15) {
            $fail('Please enter a valid phone number.')->translate();
        }
    }
}
