<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum AnnouncementKind: string implements HasLabel
{
    case General = 'general';
    case Academic = 'academic';

    public function getLabel(): string
    {
        return match ($this) {
            self::General => __('General news'),
            self::Academic => __('About studying'),
        };
    }
}
