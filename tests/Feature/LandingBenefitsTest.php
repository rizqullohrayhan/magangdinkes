<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingBenefitsTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_displays_benefits_for_all_participants(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSeeText('Manfaat Magang bagi Semua Pihak')
            ->assertSeeText('Bagi Mahasiswa')
            ->assertSeeText('Bagi Dinas Kesehatan')
            ->assertSeeText('Bagi Perguruan Tinggi')
            ->assertSeeText('Pengalaman kerja nyata di lingkungan instansi pemerintah')
            ->assertSeeText('Dukungan tenaga tambahan dalam pelaksanaan kegiatan dan program kerja')
            ->assertSeeText('Dukungan pencapaian kurikulum berbasis praktik')
            ->assertSee('https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.7.2/css/all.min.css', false)
            ->assertSee('class="fa-solid fa-graduation-cap"', false)
            ->assertSee('class="fa-solid fa-hospital"', false)
            ->assertSee('class="fa-solid fa-school"', false);
    }
}
