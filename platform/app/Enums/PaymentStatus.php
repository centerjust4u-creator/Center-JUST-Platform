<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum PaymentStatus: string implements HasColor, HasLabel
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    /** Approved by mistake, and taken back. */
    case Reversed = 'reversed';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => __('Being checked'),
            self::Approved => __('Approved'),
            self::Rejected => __('Not accepted'),
            self::Reversed => __('Approval taken back'),
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Approved => 'success',
            self::Rejected => 'danger',
            self::Reversed => 'gray',
        };
    }
}
