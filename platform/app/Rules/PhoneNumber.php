<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Accepts local and international numbers, after latinDigits() has converted Arabic digits. */
class PhoneNumber implements ValidationRule
{
    /** Arabic keyboards type phone numbers as ٠١٢; they are stored as 012. */
    public static function latinDigits(string $value): string
    {
        return strtr($value, array_combine(
            mb_str_split('٠١٢٣٤٥٦٧٨٩۰۱۲۳۴۵۶۷۸۹'),
            str_split('01234567890123456789'),
        ));
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $digits = preg_replace('/\D/', '', (string) $value);
        if (! preg_match('/^\+?[\d\s()-]{8,32}$/', (string) $value) || strlen($digits) < 8 || strlen($digits) > 15) {
            $fail('Please enter a valid phone number.')->translate();
        }
    }
}
