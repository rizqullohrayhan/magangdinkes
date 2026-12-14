<?php

namespace App\Notifications\Channels;

use App\Models\User;
use App\Notifications\ApplicationAcceptedNotification;
use App\Notifications\PlacementLifecycleNotification;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

/** Deliver minimal placement notices through the configured HTTPS WhatsApp gateway. */
class PlacementWhatsAppChannel
{
    /**
     * Read the recipient's current profile and omit cancellation reasons from the external payload.
     *
     * @param  User  $notifiable  Assigned participant or supervisor.
     * @param  PlacementLifecycleNotification|ApplicationAcceptedNotification  $notification  Committed placement event.
     *
     * @throws RequestException When the gateway refuses delivery.
     */
    public function send(User $notifiable, PlacementLifecycleNotification|ApplicationAcceptedNotification $notification): void
    {
        $phone = $notifiable->intern?->phone ?? $notifiable->supervisor?->phone;
        $url = config('notifications.whatsapp.url');
        $token = config('notifications.whatsapp.token');
        if (! $phone || ! $token || ! $url || parse_url($url, PHP_URL_SCHEME) !== 'https') {
            return;
        }
        Http::withToken($token)->withoutRedirecting()->timeout(10)->post($url, [
            'to' => $phone,
            'message' => ($notification instanceof PlacementLifecycleNotification && $notification->cancelled ? 'Penempatan magang dibatalkan.' : 'Ada penempatan magang baru.')
                .' Silakan masuk ke SIMAGANG untuk melihat detail.',
        ])->throw();
    }
}
