<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/** Whether a student can open a course today. */
enum AccessState: string implements HasColor, HasLabel
{
    case Active = 'active';
    case Upcoming = 'upcoming';
    case Ended = 'ended';
    case Stopped = 'stopped';

    public function getLabel(): string
    {
        return match ($this) {
            self::Active => __('Open'),
            self::Upcoming => __('Not started yet'),
            self::Ended => __('Ended'),
            self::Stopped => __('Stopped'),
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Upcoming => 'warning',
            self::Ended => 'gray',
            self::Stopped => 'danger',
        };
    }
}
