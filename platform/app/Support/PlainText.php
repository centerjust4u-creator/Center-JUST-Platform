<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/** Shows what a person typed exactly as typed, for pages and emails. */
class PlainText
{
    /** Every symbol is encoded, so that none can become formatting, also where the text passes through Markdown. */
    public static function encode(string $text): string
    {
        $encoded = preg_replace_callback('/[^\p{L}\p{M}\p{N}\s]/u', fn (array $found) => '&#'.mb_ord($found[0]).';', $text);

        return preg_replace('/\R/u', '<br>', $encoded);
    }

    /** The same, but web addresses can be pressed. Only for what staff and instructors write. */
    public static function withLinks(string $text): HtmlString
    {
        $parts = preg_split('~(https?://[^\s<>"]*[^\s<>".,:;!?()\[\]\'،؛؟])~iu', $text, flags: PREG_SPLIT_DELIM_CAPTURE);
        $html = '';
        foreach ($parts as $index => $part) {
            $safe = self::encode($part);
            $html .= $index % 2 ? "<a href=\"$safe\" target=\"_blank\" rel=\"noopener noreferrer\" dir=\"ltr\">$safe</a>" : $safe;
        }

        return new HtmlString($html);
    }
}
