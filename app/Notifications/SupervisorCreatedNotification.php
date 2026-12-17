<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Describe the new supervisor account using current login data. */
class SupervisorCreatedNotification extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(public string $email, public string $name)
    {
        //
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
            ->subject('Pembuatan Akun Pembimbing '.config('app.name'))
            ->greeting("Halo {$this->name},")
            ->line('Anda telah didaftarkan sebagai Pembimbing pada '.config('app.name'))
            ->line('Berikut adalah informasi mengenai akun Anda:')
            ->line("Email: {$this->email}")
            ->line('Segera ganti password Anda atau gunakan tombol berikut untuk ubah password Anda agar dapat mengakses akun Anda.')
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
