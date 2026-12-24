<?php

namespace App\Notifications;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Support\PlainText;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\HtmlString;

/** Tells a student what was decided about their payment. */
class PaymentDecided extends Notification implements ShouldQueue
{
    use Queueable;

    private readonly PaymentStatus $status;

    private readonly ?string $decisionId;

    public function __construct(private readonly Payment $payment)
    {
        // Kept, because the payment may change again before a waiting email is sent.
        $this->status = $payment->status;
        $this->decisionId = $payment->decision()?->getKey();
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $payment = $this->payment->loadMissing(['course', 'decisions', 'subscription']);
        $course = ['course' => $payment->course->text('title')];
        $why = $payment->decisions->firstWhere('id', $this->decisionId)?->explanation();
        $mail = new MailMessage;

        if ($this->status === PaymentStatus::Approved) {
            $lastDay = $payment->subscription?->ends_on?->translatedFormat('j F Y');

            return $mail->subject(__('Payment confirmed: :course', $course))
                ->line(__('We have received your payment of :amount for ":course".', ['amount' => $payment->received(), ...$course]))
                ->line(__('The course is open for you. You will find its lectures and study materials in your learning portal.'))
                ->when($lastDay, fn (MailMessage $mail) => $mail->line(__('You can use it until :date.', ['date' => $lastDay])))
                ->action(__('Open my courses'), route('learn.courses'));
        }

        return $mail->subject($this->status === PaymentStatus::Rejected ? __('Please check your payment: :course', $course) : __('Payment no longer confirmed: :course', $course))
            ->line($this->status === PaymentStatus::Rejected
                ? __('We could not confirm your payment for ":course".', $course)
                : __('We had confirmed your payment for ":course", but that was a mistake, so the access it opened is closed.', $course))
            ->when($why, fn (MailMessage $mail) => $mail->line(new HtmlString('<strong dir="auto">'.PlainText::encode($why).'</strong>')))
            ->line($this->status === PaymentStatus::Rejected
                ? __('You can correct it and send it again. If you think this is wrong, reply to this email.')
                : __('Your progress is kept. If you think this is wrong, reply to this email.'))
            ->action(__('See my payments'), route('learn.payments'));
    }
}
