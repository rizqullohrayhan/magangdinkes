<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AcceptanceLetterIssuedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $trackingCode) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Surat Penerimaan Magang SIMAGANG')
            ->line("Surat penerimaan untuk pengajuan {$this->trackingCode} telah tersedia.")
            ->action('Cek status pengajuan', route('status'));
    }
}
