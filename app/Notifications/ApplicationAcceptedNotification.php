<?php

namespace App\Notifications;

use App\Models\Subdivision;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ApplicationAcceptedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(public string $trackingCode, public string $email, public string $name, public Subdivision $subdivision, public string $password)
    {
        $this->afterCommit();
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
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
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            //
        ];
    }
}
