<?php

namespace App\Filament\Support;

use Filament\Support\Contracts\HasLabel;

/** The headings of the side menu, in the order they appear. */
enum AdminMenu implements HasLabel
{
    case Students;
    case Teaching;
    case Control;

    public function getLabel(): string
    {
        return match ($this) {
            self::Students => __('Students and requests'),
            self::Teaching => __('Teaching'),
            self::Control => __('Administration'),
        };
    }
}
