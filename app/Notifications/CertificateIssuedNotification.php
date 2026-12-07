<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Queues an intern notification for a final certificate published by SDMK. */
class CertificateIssuedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Capture the issued certificate ID and number for the authenticated download notification.
     *
     * @param int $certificateId Primary key included in the authenticated download route.
     * @param string $number Number assigned to the issued certificate.
     */
    public function __construct(public int $certificateId, public string $number) {}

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
     * Compose the final certificate notice and link to the intern's authorized download route.
     *
     * @param object $notifiable Laravel recipient or on-demand mail notification target.
     * @return MailMessage
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Sertifikat Magang SIMAGANG')
            ->line("Sertifikat magang nomor {$this->number} telah terbit.")
            ->action('Unduh sertifikat final', route('in.certificate.download', $this->certificateId));
    }
}
