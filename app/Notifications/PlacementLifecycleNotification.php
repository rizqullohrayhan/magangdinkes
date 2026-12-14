<?php

namespace App\Notifications;

use App\Models\Placement;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Sends placement changes without account credentials. */
class PlacementLifecycleNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /** Capture the assignment and whether it was cancelled. */
    public function __construct(public Placement $placement, public bool $cancelled) {}

    /**
     * Resolve the configured delivery channels for this event.
     *
     * @param object $notifiable Participant or supervisor.
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return config($this->cancelled ? 'notifications.placement_cancelled' : 'notifications.placement_created');
    }

    /** @return MailMessage Placement and period, plus cancellation details when applicable. */
    public function toMail(object $notifiable): MailMessage
    {
        $placement = $this->placement;
        $mail = (new MailMessage)
            ->subject($this->cancelled ? 'Penempatan magang dibatalkan' : 'Penempatan magang baru')
            ->line('Peserta: '.$placement->intern->user->name)
            ->line('Sub-bidang: '.$placement->subdivision->name)
            ->line('Periode: '.$placement->start_date->format('d/m/Y').' sampai '.$placement->end_date->format('d/m/Y'));

        if ($this->cancelled) {
            $mail->line('Tanggal efektif: '.$placement->cancellation_effective_date->format('d/m/Y'))
                ->line('Alasan: '.$placement->cancellation_reason);
        }

        return $mail;
    }
}
