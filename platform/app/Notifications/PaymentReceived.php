<?php

namespace App\Notifications;

use App\Filament\Resources\Payments\PaymentResource;
use App\Models\Payment;
use App\Support\PlainText;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\HtmlString;

/** Tells the center that a payment is waiting to be checked. Always in English, like the other emails to the center. */
class PaymentReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly Payment $payment)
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
        $payment = $this->payment->loadMissing(['student.user', 'course']);
        $user = $payment->student->user;
        $mail = (new MailMessage)
            ->subject("Payment to check - {$user->name}")
            ->replyTo($user->email, $user->name)
            ->greeting('A student has sent a payment')
            ->line('The course stays closed until you check your InstaPay account and approve the payment.');
        foreach (['Student' => $user->name, 'Course' => $payment->course->title_en, 'Price' => $payment->price(), 'Transaction number' => $payment->reference] as $label => $value) {
            $mail->line(new HtmlString("<strong>$label:</strong> <span dir=\"auto\">".PlainText::encode($value).'</span>'));
        }

        return $mail->action('Check the payment', PaymentResource::getUrl('view', ['record' => $payment], panel: 'admin'))->salutation(' ');
    }
}
