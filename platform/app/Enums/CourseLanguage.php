<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/** The language a course is taught in. The website itself is in both languages, whatever this says. */
enum CourseLanguage: string implements HasLabel
{
    case English = 'english';
    case Arabic = 'arabic';

    public function getLabel(): string
    {
        return match ($this) {
            self::English => __('English'),
            self::Arabic => __('Arabic'),
        };
    }

    /** Forms hold the choice as this enum or as its text. */
    public function is(self|string|null $choice): bool
    {
        return $choice === $this || $choice === $this->value;
    }

    /** The name of its tab in each academic year. */
    public function tab(): string
    {
        return match ($this) {
            self::English => __('English Courses'),
            self::Arabic => __('Arabic Courses'),
        };
    }
}
