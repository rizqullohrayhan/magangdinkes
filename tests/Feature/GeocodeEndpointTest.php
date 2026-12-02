<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class GeocodeEndpointTest extends TestCase
{
    use RefreshDatabase;

    public function test_geocode_is_hr_only_and_returns_at_most_five_indonesia_results(): void
    {
        Http::fake(fn () => Http::response(collect(range(1, 7))->map(fn ($index) => [
            'display_name' => "Alamat {$index}, Indonesia", 'lat' => '-7.25', 'lon' => '112.75',
        ])->all()));
        $admin = User::factory()->hrAdmin()->create();

        $this->actingAs($admin)->getJson(route('hr.geocode', ['q' => 'Kantor Dinkes Surabaya']))
            ->assertOk()->assertJsonCount(5, 'results')->assertJsonPath('results.0.label', 'Alamat 1, Indonesia');

        Http::assertSent(fn (HttpRequest $request): bool => $request->hasHeader('User-Agent', config('services.maps.user_agent')));
        Http::assertSent(fn (HttpRequest $request): bool => $request['countrycodes'] === 'id' && (int) $request['limit'] === 5);

        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.44'])->actingAs(User::factory()->intern()->create())
            ->getJson(route('hr.geocode', ['q' => 'Kantor Dinkes Surabaya']))->assertForbidden();
    }

    public function test_geocode_fails_gracefully_and_is_throttled_to_one_request_per_second(): void
    {
        $admin = User::factory()->hrAdmin()->create();
        $this->actingAs($admin);
        RateLimiter::clear('geocode|127.0.0.1');
        Http::fake(fn () => Http::response([], 503));

        $this->getJson(route('hr.geocode', ['q' => 'Alamat Tidak Tersedia']))
            ->assertOk()->assertExactJson(['results' => []]);
        $this->getJson(route('hr.geocode', ['q' => 'Alamat Lain']))->assertTooManyRequests();
    }
}
