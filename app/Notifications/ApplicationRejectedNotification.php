<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ApplicationRejectedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $trackingCode, public string $reason)
    {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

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
