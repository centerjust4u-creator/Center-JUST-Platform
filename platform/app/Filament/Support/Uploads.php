<?php

namespace App\Filament\Support;

/** How large a file may be. */
class Uploads
{
    public const MATERIAL_KILOBYTES = 50 * 1024;

    public const RECEIPT_KILOBYTES = 10 * 1024;

    /** A photo or screenshot of a payment receipt. */
    public static function receiptKilobytes(): int
    {
        return min(self::RECEIPT_KILOBYTES, self::materialKilobytes());
    }

    /** Our own limit for study files, or the server's if that is lower. */
    public static function materialKilobytes(): int
    {
        $limits = array_filter(array_map(ini_parse_quantity(...), [ini_get('upload_max_filesize'), ini_get('post_max_size')]));

        return min(self::MATERIAL_KILOBYTES, ...array_map(fn (int $bytes) => intdiv($bytes, 1024), $limits ?: [PHP_INT_MAX]));
    }
}
