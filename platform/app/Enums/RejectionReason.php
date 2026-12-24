<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/** Ready-made reasons, so that every student reads them in their own language. */
enum RejectionReason: string implements HasLabel
{
    case NotReceived = 'not-received';
    case WrongAmount = 'wrong-amount';
    case UnclearReceipt = 'unclear-receipt';
    case WrongReference = 'wrong-reference';
    case Other = 'other';

    public function getLabel(): string
    {
        return match ($this) {
            self::NotReceived => __('We could not find this transfer in our account.'),
            self::WrongAmount => __('The amount is not the price of the course.'),
            self::UnclearReceipt => __('The receipt cannot be read.'),
            self::WrongReference => __('The transaction number does not match the receipt.'),
            self::Other => __('Another reason'),
        };
    }
}
