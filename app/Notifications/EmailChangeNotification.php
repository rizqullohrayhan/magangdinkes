<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Encrypt signed links on the queue and deliver only committed transitions. */
class EmailChangeNotification extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    /**
     * Capture the security event and optional single-use action.
     *
     * @param  string  $title
     * @param  string  $message
     * @param  ?string  $label
     * @param  ?string  $url
     */
    public function __construct(public string $title, public string $message, public ?string $label = null, public ?string $url = null)
    {
        $this->afterCommit();
    }

    /**
     * Configured security mail channels.
     *
     * @param  object  $notifiable
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return config('notifications.email_change');
    }

    /**
     * Render account alerts without credentials in the body.
     *
     * @param  object  $notifiable
     * @return MailMessage
     */
    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)->subject($this->title)->greeting('Halo,')->line($this->message);

        return $this->url ? $mail->action($this->label, $this->url) : $mail;
    }
}
