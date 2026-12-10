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
            ->assertSeeText('Portal Magang dan PKL')
            ->assertSeeText('Selamat Datang di')
            ->assertSeeText('SIMAGANG')
            ->assertSee('img/logo-pack-final.png', false)
            ->assertSee('href="#manfaat"', false)
            ->assertSeeText('Manfaat Magang bagi Semua Pihak')
            ->assertSeeText('Bagi Mahasiswa')
            ->assertSeeText('Bagi Dinas Kesehatan')
            ->assertSeeText('Bagi Perguruan Tinggi')
            ->assertSeeText('Pengalaman kerja nyata di lingkungan instansi pemerintah')
            ->assertSeeText('Dukungan tenaga tambahan dalam pelaksanaan kegiatan dan program kerja')
            ->assertSeeText('Dukungan pencapaian kurikulum berbasis praktik')
            ->assertSee('🎓')
            ->assertSee('🏥')
            ->assertSee('🏫');
    }
}
