<?php

namespace App\Notifications;

use App\Models\Subdivision;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Defines the retained queued acceptance email containing account credentials and subdivision
 * details.
 */
class ApplicationAcceptedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Capture the accepted applicant details and defer notification delivery until after commit.
     *
     * @param string $trackingCode Public tracking reference for the application.
     * @param string $email Email address presented as the intern account login.
     * @param string $name Recipient name used in the greeting.
     * @param Subdivision $subdivision Assigned subdivision whose division is displayed in the message.
     * @param string $password Initial password included in the legacy acceptance email.
     */
    public function __construct(public string $trackingCode, public string $email, public string $name, public Subdivision $subdivision, public string $password)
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
     * Compose the acceptance email with subdivision, division, supplied credentials and password reset
     * entry point.
     *
     * @param object $notifiable Laravel recipient or on-demand mail notification target.
     * @return MailMessage
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Penerimaan Pengajuan Magang SIMAGANG')
            ->greeting("Halo {$this->name},")
            ->line('Selamat! Pengajuan magang Anda telah diterima.')
            ->line("Anda akan ditempatkan di {$this->subdivision->division->name} - {$this->subdivision->name}.")
            ->line('Berikut adalah informasi mengenai akun Anda:')
            ->line("Email: {$this->email}")
            ->line("Password: {$this->password}")
            ->line('Segera ganti password Anda atau gunakan tombol berikut untuk ubah password Anda.')
            ->action('Ubah Password', route('password.request'));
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
