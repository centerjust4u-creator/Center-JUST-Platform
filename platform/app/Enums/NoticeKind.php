<?php

namespace App\Enums;

use App\Models\Notice;

/** What a person can be told in the learning portal. An announcement brings its own words. */
enum NoticeKind: string
{
    case Announcement = 'announcement';
    case CourseOpened = 'course-opened';
    case CourseEnding = 'course-ending';
    case PaymentApproved = 'payment-approved';
    case PaymentRejected = 'payment-rejected';
    case PaymentReversed = 'payment-reversed';
    case ResultReleased = 'result-released';
    case MessageAnswered = 'message-answered';

    public function icon(): string
    {
        return match ($this) {
            self::Announcement => 'megaphone',
            self::CourseOpened, self::CourseEnding => 'book',
            self::PaymentApproved, self::PaymentRejected, self::PaymentReversed => 'wallet',
            self::ResultReleased => 'award',
            self::MessageAnswered => 'chat',
        };
    }

    public function title(Notice $notice): string
    {
        return match ($this) {
            self::Announcement => $notice->announcement->text('title'),
            self::CourseOpened => __('Your course is ready: :course', $notice->words()),
            self::CourseEnding => __('Your access ends soon: :course', $notice->words()),
            self::PaymentApproved => __('Payment confirmed: :course', $notice->words()),
            self::PaymentRejected => __('Please check your payment: :course', $notice->words()),
            self::PaymentReversed => __('Payment no longer confirmed: :course', $notice->words()),
            self::ResultReleased => __('Your result is out: :exam', $notice->words()),
            self::MessageAnswered => __('CENTER JUST has written to you'),
        };
    }

    public function text(Notice $notice): string
    {
        return match ($this) {
            self::Announcement => $notice->announcement->text('body'),
            self::CourseOpened, self::PaymentApproved => __('The course is open for you. You will find its lectures and study materials in your learning portal.'),
            self::CourseEnding => __('You can use the course until :date. Your progress is kept.', $notice->words()),
            self::PaymentRejected => __('We could not confirm your payment for ":course".', $notice->words()),
            self::PaymentReversed => __('We had confirmed your payment for ":course", but that was a mistake, so the access it opened is closed.', $notice->words()),
            self::ResultReleased => __('You can see your result for ":exam" (:course) in your learning portal.', $notice->words()),
            self::MessageAnswered => __('Open the message to read it and to answer.'),
        };
    }

    /** The button of the email. */
    public function button(): string
    {
        return match ($this) {
            self::Announcement => __('Open it in my learning portal'),
            self::CourseOpened, self::CourseEnding => __('Open my courses'),
            self::PaymentApproved, self::PaymentRejected, self::PaymentReversed => __('See my payments'),
            self::ResultReleased => __('See my result'),
            self::MessageAnswered => __('Open the message'),
        };
    }
}
