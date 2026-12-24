<?php

namespace App\Exams;

use App\Models\Question;
use App\Models\QuestionOption;
use Illuminate\Support\Str;

/** The texts of questions. They may exist in one language only, so the other language stands in for a missing one. */
class Wording
{
    /** @param array<string, mixed>|Question|QuestionOption $source with {field}_en and {field}_ar */
    public static function of(array|Question|QuestionOption $source, string $field): ?string
    {
        $locale = app()->getLocale();

        return ($source["{$field}_$locale"] ?? null) ?: ($source[$field.($locale === 'ar' ? '_en' : '_ar')] ?? null);
    }

    /** Makes two spellings of the same answer equal: capitals, spaces, punctuation, and the usual Arabic variants. */
    public static function simplify(string $text): string
    {
        $text = strtr(Str::lower($text), ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ى' => 'ي', 'ة' => 'ه', 'ـ' => '',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']);
        // Arabic vowel signs disappear; punctuation separates words.
        $text = preg_replace('/\p{Mn}+/u', '', $text);

        return trim(preg_replace('/[^\p{L}\p{N}%]+/u', ' ', $text));
    }
}
