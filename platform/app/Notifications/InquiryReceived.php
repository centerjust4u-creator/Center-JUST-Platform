<?php

namespace App\Notifications;

use App\Models\Inquiry;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\HtmlString;

/** Tells the center about a new message. Always in English, whatever language the visitor used. */
class InquiryReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Inquiry $inquiry)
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
            ->greeting($inquiry->topic->label());

        $details = array_filter([
            'Name' => $inquiry->name,
            'Email' => $inquiry->email,
            'Phone' => $inquiry->phone,
            'Academic year' => $inquiry->academicYear?->name_en,
            'Course' => $inquiry->course?->title_en,
            'Study mode' => $inquiry->study_mode?->label(),
            'Message' => $inquiry->message,
        ]);
        foreach ($details as $label => $value) {
            $mail->line(new HtmlString('<strong>'.$label.':</strong> <span dir="auto">'.self::plain($value).'</span>'));
        }

        return $mail->salutation(' ');
    }

    /** The visitor's words exactly as typed: every symbol is encoded, so none can become a link or formatting. */
    public static function plain(string $text): string
    {
        $encoded = preg_replace_callback('/[^\p{L}\p{M}\p{N}\s]/u', fn ($found) => '&#'.mb_ord($found[0]).';', $text);

        return preg_replace('/\R/u', '<br>', $encoded);
    }
}
