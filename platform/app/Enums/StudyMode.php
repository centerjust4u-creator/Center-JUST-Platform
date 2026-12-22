<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum StudyMode: string implements HasLabel
{
    case Center = 'center';
    case Online = 'online';

    public function label(): string
    {
        return $this === self::Center ? __('In the center') : __('Online');
    }

    public function getLabel(): string
    {
        return $this->label();
    }
}
