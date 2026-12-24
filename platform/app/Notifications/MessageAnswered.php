<?php

namespace App\Notifications;

use App\Models\Message;
use App\Support\PlainText;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\HtmlString;

/** Brings our answer to the person who wrote to us. People without an account answer by email. */
class MessageAnswered extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly Message $message, private readonly bool $inPortal) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $inquiry = $this->message->loadMissing('inquiry')->inquiry;

        return (new MailMessage)
            ->subject(__('CENTER JUST has written to you'))
            ->line(new HtmlString('<span dir="auto">'.PlainText::withLinks($this->message->body).'</span>'))
            ->when($inquiry->message, fn (MailMessage $mail) => $mail->line(new HtmlString('<em>'.e(__('Your message:')).'</em><br><span dir="auto">'.PlainText::encode($inquiry->message).'</span>')))
            ->when($this->inPortal,
                fn (MailMessage $mail) => $mail->action(__('Open the message'), route('learn.help.show', $inquiry)),
                fn (MailMessage $mail) => $mail->line(__('To answer, reply to this email.')));
    }
}
