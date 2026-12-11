<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Verify that visitors can discover the PWA from the landing page.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('rel="manifest" href="'.route('pwa.manifest').'"', false)
            ->assertSee('icons/icon-180x180.png')
            ->assertSee(url('pwa.js'));
    }

    /**
     * Verify that the public manifest advertises the configured name and usable install icons.
     */
    public function test_the_pwa_manifest_uses_the_configured_name_and_public_icons(): void
    {
        config(['app.name' => 'SIMAGANG Demo']);

        $manifest = $this->get(route('pwa.manifest'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/manifest+json')
            ->assertJsonPath('name', 'SIMAGANG Demo')
            ->assertJsonPath('display', 'standalone')
            ->assertJsonPath('start_url', './');

        foreach ([192, 512] as $size) {
            $icon = "icons/icon-{$size}x{$size}.png";

            $manifest->assertJsonFragment(['src' => $icon, 'sizes' => "{$size}x{$size}", 'type' => 'image/png']);
            $image = getimagesize(public_path($icon));
            $this->assertSame([$size, $size, IMAGETYPE_PNG], array_slice($image, 0, 3));
        }
    }
}
