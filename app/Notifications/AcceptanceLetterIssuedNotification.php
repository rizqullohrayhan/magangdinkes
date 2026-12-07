<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Queues the leader's notification after a signed acceptance letter has been issued. */
class AcceptanceLetterIssuedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Capture the tracking code for the letter issuance message.
     *
     * @param string $trackingCode Public tracking reference for the application.
     */
    public function __construct(public string $trackingCode) {}

    /**
     * Select the mail channel used for this notification.
     *
     * @param object $notifiable Laravel recipient or on-demand mail notification target.
     * @return list<string> The mail channel.
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Compose the issuance notice with the application tracking code and public status link.
     *
     * @param object $notifiable Laravel recipient or on-demand mail notification target.
     * @return MailMessage
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Surat Penerimaan Magang SIMAGANG')
            ->line("Surat penerimaan untuk pengajuan {$this->trackingCode} telah tersedia.")
            ->action('Cek status pengajuan', route('status'));
    }
}
