<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Acknowledges public application submission to the leader using the tracking code and status URL. */
class ApplicationSubmittedNotification extends Notification
{
    use Queueable;

    /**
     * Capture the leader name and tracking code for the acknowledgment.
     *
     * @param string $trackingCode Public tracking reference for the application.
     * @param string $name Recipient name used in the greeting.
     */
    public function __construct(public string $trackingCode, public string $name)
    {
        $this->afterCommit();
    }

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
     * Compose a submission acknowledgment with the leader name, tracking code and public status link.
     *
     * @param object $notifiable Laravel recipient or on-demand mail notification target.
     * @return MailMessage
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Pembaruan Pengajuan Magang SIMAGANG')
            ->greeting("Halo {$this->name},")
            ->line('Pengajuan magang Anda telah terkirim.')
            ->line("Gunakan kode {$this->trackingCode} untuk melacak status pengajuan Anda.")
            ->action('Cek status pengajuan', route('status'));
    }

    /**
     * Return an empty payload for array-based serialization.
     *
     * @param object $notifiable Laravel recipient or on-demand mail notification target.
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
        ];
    }
}
