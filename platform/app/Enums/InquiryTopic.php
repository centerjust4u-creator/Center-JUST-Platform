<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum InquiryTopic: string implements HasLabel
{
    case Course = 'course';
    case Instructor = 'instructor';
    case Story = 'story';
    case Other = 'other';
    /** A signed-in student asking for a place in a course. Not offered on the contact form. */
    case PlaceRequest = 'place-request';

    /** @return list<self> */
    public static function forContactForm(): array
    {
        return [self::Course, self::Instructor, self::Story, self::Other];
    }

    public function label(): string
    {
        return __(match ($this) {
            self::Course => 'A course',
            self::Instructor => 'An instructor',
            self::Story => 'My experience as a student',
            self::Other => 'Something else',
            self::PlaceRequest => 'Request for a place in a course',
        });
    }

    public function getLabel(): string
    {
        return $this->label();
    }
}
