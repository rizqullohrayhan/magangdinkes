<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Supplies Indonesian address suggestions to the attendance location editor using Nominatim and
 * shared cache.
 */
class AddressGeocoder
{
    /**
     * Trim the query and cache up to five results for one day under a hash of the lowercase text. Send an
     * Indonesia-scoped request with the configured user agent and eight-second timeout. Cache empty
     * results for failed requests and drop entries without labels.
     *
     * @param string $query Address text sent to the geocoder after trimming.
     * @return list<array{label: string, latitude: float, longitude: float}>
     */
    public function search(string $query): array
    {
        $query = trim($query);
        $cacheKey = 'address-geocode:'.hash('sha256', mb_strtolower($query));

        return Cache::remember($cacheKey, now()->addDay(), /** Fetch Indonesian address suggestions when the cache misses. */ function () use ($query): array {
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
                    ->map(/** Normalize the provider's label and coordinate values. */ fn (array $result): array => [
                        'label' => (string) ($result['display_name'] ?? ''),
                        'latitude' => (float) ($result['lat'] ?? 0),
                        'longitude' => (float) ($result['lon'] ?? 0),
                    ])
                    ->filter(/** Remove results without display text. */ fn (array $result): bool => $result['label'] !== '')
                    ->values()
                    ->all();
            } catch (Throwable) {
                return [];
            }
        });
    }
}
