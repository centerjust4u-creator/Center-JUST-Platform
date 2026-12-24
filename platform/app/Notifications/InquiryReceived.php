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

/** Tells the center about a new message. Always in English, whatever language the visitor used. */
class InquiryReceived extends Notification implements ShouldQueue
{
    use Queueable;

    /** @param string|null $further what the student wrote after our answer */
    public function __construct(public Inquiry $inquiry, private readonly ?string $further = null)
    {
        $this->locale('en');
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $inquiry = $this->inquiry;
        $mail = (new MailMessage)
            ->subject("{$inquiry->topic->label()} - {$inquiry->name}")
            ->replyTo($inquiry->email, $inquiry->name)
            ->greeting($this->further === null ? $inquiry->topic->label() : "{$inquiry->name} has written again");

        $details = array_filter([
            'Name' => $inquiry->name,
            'Email' => $inquiry->email,
            'Phone' => $inquiry->phone,
            'Academic year' => $inquiry->academicYear?->name_en,
            'Course' => $inquiry->course?->title_en,
            'Study mode' => $inquiry->study_mode?->label(),
            'Message' => $this->further ?? $inquiry->message,
        ]);
        foreach ($details as $label => $value) {
            $mail->line(new HtmlString('<strong>'.$label.':</strong> <span dir="auto">'.PlainText::encode($value).'</span>'));
        }

        return $mail->action('Open and answer', InquiryResource::getUrl('view', ['record' => $inquiry], panel: 'admin'))->salutation(' ');
    }
}
