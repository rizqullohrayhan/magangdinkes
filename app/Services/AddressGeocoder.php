<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class AddressGeocoder
{
    /** @return list<array{label: string, latitude: float, longitude: float}> */
    public function search(string $query): array
    {
        $query = trim($query);
        $cacheKey = 'address-geocode:'.hash('sha256', mb_strtolower($query));

        return Cache::remember($cacheKey, now()->addDay(), function () use ($query): array {
            try {
                $response = Http::timeout(8)
                    ->withUserAgent((string) config('services.maps.user_agent'))
                    ->get((string) config('services.maps.nominatim_url'), [
                        'q' => $query,
                        'format' => 'jsonv2',
                        'countrycodes' => 'id',
                        'limit' => 5,
                    ]);

                if (! $response->successful()) {
                    return [];
                }

                return collect($response->json())
                    ->take(5)
                    ->map(fn (array $result): array => [
                        'label' => (string) ($result['display_name'] ?? ''),
                        'latitude' => (float) ($result['lat'] ?? 0),
                        'longitude' => (float) ($result['lon'] ?? 0),
                    ])
                    ->filter(fn (array $result): bool => $result['label'] !== '')
                    ->values()
                    ->all();
            } catch (Throwable) {
                return [];
            }
        });
    }
}
