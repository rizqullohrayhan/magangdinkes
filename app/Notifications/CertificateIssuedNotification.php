<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CertificateIssuedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $certificateId, public string $number) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Sertifikat Magang SIMAGANG')
            ->line("Sertifikat magang nomor {$this->number} telah terbit.")
            ->action('Unduh sertifikat final', route('in.certificate.download', $this->certificateId));
    }
}
