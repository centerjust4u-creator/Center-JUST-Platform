<?php

namespace App\Notifications;

use App\Filament\Pages\Backups;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells the center that no copy of the database was made. Always in English, like the other emails to the center. */
class BackupFailed extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct()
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
        return (new MailMessage)->error()
            ->subject('The copy of the database was not made')
            ->greeting('The copy of the database was not made')
            ->line('The website works as usual, and the earlier copies are still there.')
            ->line('Please open the page "Backups" and press "Make a copy now". If it fails again, ask for technical help and show the message on that page.')
            ->action('Open the page', Backups::getUrl(panel: 'admin'))->salutation(' ');
    }
}
