<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** A web page with its whole program inside it. The closed frame a game runs in lets nothing be fetched from elsewhere. */
class GameFile implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $html = (string) $value->get();
        if (! in_array(strtolower($value->getClientOriginalExtension()), ['html', 'htm'], true) || ! preg_match('/<(!doctype\s+html|html|head|body|script)\b/i', $html)) {
            $fail(__('This kind of file is not accepted. Choose an HTML file.'));

            return;
        }
        // Whole scripts are matched, so that a script tag written inside the text of another one does not count.
        preg_match_all('~<script\b([^>]*)>.*?</script~is', $html, $scripts);
        foreach ($scripts[1] as $attributes) {
            if (preg_match('/(?:^|\s)src\s*=\s*["\']?(?!data:)([^"\'\s>]+)/i', $attributes, $source)) {
                $fail(__('This game needs another file that is not inside it: :file. Use a game that is complete in one HTML file.', ['file' => $source[1]]));

                return;
            }
        }
    }
}
