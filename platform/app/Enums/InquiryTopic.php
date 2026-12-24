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
    /** A student's question to the instructor of one of their courses. */
    case CourseQuestion = 'course-question';
    case Technical = 'technical';
    case Payment = 'payment';
    /** A conversation that staff or an instructor began. */
    case FromCenter = 'from-center';

    /** @return list<self> */
    public static function forContactForm(): array
    {
        return [self::Course, self::Instructor, self::Story, self::Other];
    }

    /** What a signed-in student can choose under "Help & Support". @return list<self> */
    public static function forStudents(): array
    {
        return [self::CourseQuestion, self::Technical, self::Payment, self::Other];
    }

    /** The conversations an instructor can have about their courses. @return list<self> */
    public static function forInstructors(): array
    {
        return [self::CourseQuestion, self::FromCenter];
    }

    public function label(): string
    {
        return __(match ($this) {
            self::Course => 'A course',
            self::Instructor => 'An instructor',
            self::Story => 'My experience as a student',
            self::Other => 'Something else',
            self::PlaceRequest => 'Request for a place in a course',
            self::CourseQuestion => 'A question about my course',
            self::Technical => 'A problem with the website or a video',
            self::Payment => 'A payment or my access',
            self::FromCenter => 'Message from CENTER JUST',
        });
    }

    public function getLabel(): string
    {
        return $this->label();
    }
}
