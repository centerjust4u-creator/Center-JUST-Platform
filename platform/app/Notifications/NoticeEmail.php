<?php

namespace App\Notifications;

use App\Enums\NoticeKind;
use App\Models\Notice;
use App\Support\PlainText;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\HtmlString;

/** The email of a notice. Notice::sendWaitingEmails decides when it goes out. */
class NoticeEmail extends Notification
{
    public function __construct(public readonly Notice $notice) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $text = $this->notice->text();

        return (new MailMessage)
            ->subject($this->notice->title())
            ->when($this->notice->kind === NoticeKind::Announcement, fn (MailMessage $mail) => $mail->greeting(new HtmlString(PlainText::encode($this->notice->title()))))
            ->line(new HtmlString('<span dir="auto">'.PlainText::withLinks($text).'</span>'))
            ->action($this->notice->kind->button(), url($this->notice->link));
    }
}
