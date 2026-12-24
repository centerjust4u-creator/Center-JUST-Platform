<?php

namespace App\Notifications;

use App\Filament\Resources\Inquiries\InquiryResource;
use App\Models\Inquiry;
use App\Support\PlainText;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\HtmlString;

/** Tells an instructor that a student of their course has written. The student's address and number are not in it. */
class StudentQuestion extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly Inquiry $inquiry, private readonly string $words) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('A question from a student: :course', ['course' => $this->inquiry->course->text('title')]))
            ->line(new HtmlString('<strong><bdi>'.PlainText::encode($this->inquiry->name).'</bdi></strong>'))
            ->line(new HtmlString('<span dir="auto">'.PlainText::encode($this->words).'</span>'))
            ->action(__('Answer the student'), InquiryResource::getUrl('view', ['record' => $this->inquiry], panel: 'teach'));
    }
}
