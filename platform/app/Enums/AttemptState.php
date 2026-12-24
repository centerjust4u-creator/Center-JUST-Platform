<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum AttemptState: string implements HasColor, HasLabel
{
    case InProgress = 'in-progress';
    case WaitingForMarks = 'waiting';
    case Marked = 'marked';
    case Cancelled = 'cancelled';

    public function getLabel(): string
    {
        return match ($this) {
            self::InProgress => __('Taking it now'),
            self::WaitingForMarks => __('Waiting for your marks'),
            self::Marked => __('Marked'),
            self::Cancelled => __('Cancelled'),
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::InProgress => 'info',
            self::WaitingForMarks => 'warning',
            self::Marked => 'success',
            self::Cancelled => 'gray',
        };
    }
}
