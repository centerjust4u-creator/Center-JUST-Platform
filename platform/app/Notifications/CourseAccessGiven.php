<?php

namespace App\Notifications;

use App\Models\Enrollment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells a student that a course is open for them. */
class CourseAccessGiven extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly Enrollment $enrollment) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $enrollment = $this->enrollment->load(['course', 'subscriptions']);
        $title = $enrollment->course->text('title');
        $lastDay = $enrollment->lastDay()?->translatedFormat('j F Y');
        $firstDay = $enrollment->firstDay();

        return (new MailMessage)
            ->subject(__('Your course is ready: :course', ['course' => $title]))
            ->line(__('CENTER JUST has opened ":course" for you. You will find its lectures and study materials in your learning portal.', ['course' => $title]))
            ->when($firstDay?->isFuture(), fn (MailMessage $mail) => $mail->line(__('It opens on :date.', ['date' => $firstDay->translatedFormat('j F Y')])))
            ->when($lastDay, fn (MailMessage $mail) => $mail->line(__('You can use it until :date.', ['date' => $lastDay])))
            ->action(__('Open my courses'), route('learn.courses'));
    }
}
