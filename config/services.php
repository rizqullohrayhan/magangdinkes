<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // Leaflet tile settings, address geocoding endpoint and SDMK attendance radius bounds.
    'maps' => [
        // Use a different provider for deployments with heavier traffic than the public OSM tile service supports.
        'tile_url' => env('MAP_TILE_URL', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'),
        'attribution' => env('MAP_ATTRIBUTION', '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap contributors</a>'),
        // AddressGeocoder supplies the configured user agent when querying this endpoint.
        'nominatim_url' => env('MAP_NOMINATIM_URL', 'https://nominatim.openstreetmap.org/search'),
        'user_agent' => env('MAP_USER_AGENT', env('APP_NAME', 'SIMAGANG').' (contact: '.env('APP_CONTACT_EMAIL', 'admin@example.test').')'),
        'radius_min' => (int) env('MAP_RADIUS_MIN', 20),
        'radius_max' => (int) env('MAP_RADIUS_MAX', 1000),
    ],

];
