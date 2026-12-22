<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum VideoStatus: string implements HasColor, HasLabel
{
    case Uploading = 'uploading';
    case Ready = 'ready';

    public function getLabel(): string
    {
        return $this === self::Ready ? __('Ready') : __('Not fully uploaded');
    }

    public function getColor(): string
    {
        return $this === self::Ready ? 'success' : 'warning';
    }
}
