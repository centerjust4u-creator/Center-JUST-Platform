<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/** Whom an announcement is for. */
enum Audience: string implements HasLabel
{
    case Everyone = 'everyone';
    case Years = 'years';
    case Subjects = 'subjects';
    case Courses = 'courses';
    case People = 'people';
    case Instructors = 'instructors';

    public function getLabel(): string
    {
        return match ($this) {
            self::Everyone => __('All students'),
            self::Years => __('Students of an academic year'),
            self::Subjects => __('Students of a subject'),
            self::Courses => __('Students of a course'),
            self::People => __('Students I choose'),
            self::Instructors => __('All instructors'),
        };
    }
}
