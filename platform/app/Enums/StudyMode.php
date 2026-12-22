<?php

namespace App\Enums;

enum StudyMode: string
{
    case Center = 'center';
    case Online = 'online';

    public function label(): string
    {
        return $this === self::Center ? __('In the center') : __('Online');
    }
}
