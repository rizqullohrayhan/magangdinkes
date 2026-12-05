<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ApplicationGroupSummaryNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /** @param array<int, array{name: string, placement: ?string}> $members */
    public function __construct(public string $trackingCode, public array $members)
    {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject('Hasil Verifikasi Pengajuan Magang SIMAGANG')
            ->line("Verifikasi anggota pengajuan {$this->trackingCode} telah selesai.");

        foreach ($this->members as $member) {
            $placement = $member['placement'] ?? 'Ditolak';
            $message->line($member['name'].' - '.$placement);
        }

        return $message->action('Cek status pengajuan', route('status'));
    }
}
