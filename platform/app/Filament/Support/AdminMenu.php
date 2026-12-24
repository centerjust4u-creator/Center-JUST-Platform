<?php

namespace App\Filament\Support;

use Filament\Facades\Filament;
use Filament\Support\Contracts\HasLabel;

/** The headings of the side menu, in the order they appear. */
enum AdminMenu implements HasLabel
{
    case Students;
    case Payments;
    case Teaching;
    case Exams;
    case Control;

    /** In the instructors' pages the menu is short and has no headings. */
    public static function group(self $group): ?self
    {
        return self::isTeaching() ? null : $group;
    }

    /** Whether the person is in the instructors' pages, which show only their own courses. */
    public static function isTeaching(): bool
    {
        return Filament::getCurrentPanel()?->getId() === 'teach';
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::Students => __('Students and requests'),
            self::Payments => __('Payments'),
            self::Teaching => __('Teaching'),
            self::Exams => __('Questions and exams'),
            self::Control => __('Administration'),
        };
    }
}
