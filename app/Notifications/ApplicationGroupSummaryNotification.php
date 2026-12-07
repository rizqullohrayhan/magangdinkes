<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Queues the SDMK verification outcome for each application_member in one email to the application
 * leader.
 */
class ApplicationGroupSummaryNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Capture the tracking code and member outcomes, and defer delivery until after commit.
     *
     * @param string $trackingCode Public tracking reference for the application.
     * @param array<int, array{name: string, placement: ?string}> $members Member names and placement summaries; a null placement represents rejection.
     */
    public function __construct(public string $trackingCode, public array $members)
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
     * List each member's placement or rejection under the tracking code and link to public status.
     *
     * @param object $notifiable Laravel recipient or on-demand mail notification target.
     * @return MailMessage
     */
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
