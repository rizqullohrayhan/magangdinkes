<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class QueuedResetPasswordNotification extends ResetPassword implements ShouldQueue
{
    use Queueable;

    protected function buildMailMessage($url): MailMessage
    {
        $expireMinutes = config('auth.passwords.' . config('auth.defaults.passwords') . '.expire', 60);
        $appName = env('APP_NAME', 'SIMAGANG');

        return (new MailMessage)
            ->subject("Atur Ulang Kata Sandi {$appName}")
            ->greeting('Halo,')
            ->line("Anda menerima email ini karena kami menerima permintaan atur ulang kata sandi untuk akun {$appName} Anda.")
            ->action('Atur Ulang Kata Sandi', $url)
            ->line("Tautan atur ulang kata sandi ini akan kedaluwarsa dalam {$expireMinutes} menit.")
            ->line('Jika Anda tidak mengajukan permintaan ini, abaikan email ini.');
    }
}
