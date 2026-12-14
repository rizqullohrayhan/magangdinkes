<?php

use App\Notifications\Channels\PlacementWhatsAppChannel;

$channels = array_values(array_filter([
    env('PLACEMENT_MAIL_ENABLED', true) ? 'mail' : null,
    env('PLACEMENT_WHATSAPP_ENABLED', false) ? PlacementWhatsAppChannel::class : null,
]));

return [
    'email_change' => ['mail'],
    'placement_created' => $channels,
    'placement_cancelled' => $channels,
    'whatsapp' => [
        'url' => env('PLACEMENT_WHATSAPP_URL'),
        'token' => env('PLACEMENT_WHATSAPP_TOKEN'),
    ],
];
