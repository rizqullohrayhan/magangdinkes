<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Queues the application rejection decision for the leader after SDMK verification. */
class ApplicationRejectedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Capture the tracking code and rejection reason and defer notification delivery until after commit.
     *
     * @param string $trackingCode Public tracking reference for the application.
     * @param string $reason Text explaining the decision, when required by the workflow.
     */
    public function __construct(public string $trackingCode, public string $reason)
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
     * Compose the rejection email with the reason, tracking code and public status link.
     *
     * @param object $notifiable Laravel recipient or on-demand mail notification target.
     * @return MailMessage
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Pembaruan Pengajuan Magang SIMAGANG')
            ->greeting('Halo,')
            ->line("Pengajuan dengan kode {$this->trackingCode} belum dapat diterima.")
            ->line("Alasan: {$this->reason}")
            ->action('Cek status pengajuan', route('status'));
    }
}
