<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingBenefitsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Verify the landing page presents benefits and the requested navigation.
     *
     * @return void
     */
    public function test_landing_displays_benefits_for_all_participants(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSeeText('Selamat Datang di')
            ->assertSeeText(config('app.name'))
            ->assertSee('img/logo-pack-final.png', false)
            ->assertDontSee('Portal Magang dan PKL')
            ->assertSee('class="navbar-nav public-nav-links"', false)
            ->assertSee('<a class="nav-link" href="'.route('apply').'">Ajukan Magang</a>', false)
            ->assertSee('<a class="nav-link" href="'.route('status').'">Cek Status</a>', false)
            ->assertSee('<a class="nav-link" href="'.route('verify').'">Verifikasi Sertifikat</a>', false)
            ->assertSee('<a class="btn btn-primary public-login-button" href="'.route('login').'">Masuk</a>', false)
            ->assertDontSee('<a class="nav-link" href="#manfaat"', false)
            ->assertSeeText('Manfaat Magang di Dinas Kesehatan Jawa Timur')
            ->assertSeeText('Bagi Mahasiswa')
            ->assertSeeText('Bagi Dinas Kesehatan')
            ->assertSeeText('Bagi Perguruan Tinggi')
            ->assertSeeText('Pengalaman kerja nyata di lingkungan instansi pemerintah')
            ->assertSeeText('Dukungan tenaga tambahan dalam pelaksanaan kegiatan dan program kerja')
            ->assertSeeText('Dukungan pencapaian kurikulum berbasis praktik')
            ->assertSeeText('Bidang & Kuota Tersedia')
            ->assertSee('class="card landing-requirements-card"', false)
            ->assertSeeText('Persiapan Peserta')
            ->assertSeeText('Syarat Pendaftaran')
            ->assertSeeText('Mahasiswa/siswa aktif dari institusi terdaftar')
            ->assertSeeText('Surat pengantar resmi (PDF)')
            ->assertSeeText('Periode minimal 1 bulan')
            ->assertSeeText('Bersedia mengikuti aturan presensi dan logbook')
            ->assertSee('<nav class="foot-links" aria-label="Navigasi footer">', false)
            ->assertSee('class="foot-bottom"', false)
            ->assertSeeText('Dinas Kesehatan Provinsi Jawa Timur. Jatim ©')
            ->assertSee('🎓')
            ->assertSee('🏥')
            ->assertSee('🏫');
    }

    /**
     * Verify public pages share the Dinkes header for consistent navigation.
     *
     * @return void
     */
    public function test_public_pages_share_the_dinkes_header(): void
    {
        foreach ([route('apply'), route('status'), route('verify'), route('login')] as $url) {
            $this->get($url)->assertOk()
                ->assertSee('img/logo-pack-final.png', false)
                ->assertSee('class="navbar-nav public-nav-links"', false)
                ->assertSee('<a class="nav-link" href="'.route('landing').'">Beranda</a>', false)
                ->assertSee('<a class="nav-link" href="'.route('apply').'">Ajukan Magang</a>', false)
                ->assertSee('<a class="nav-link" href="'.route('status').'">Cek Status</a>', false)
                ->assertSee('<a class="nav-link" href="'.route('verify').'">Verifikasi Sertifikat</a>', false)
                ->assertSee('<a class="btn btn-primary public-login-button" href="'.route('login').'">Masuk</a>', false)
                ->assertSee('<nav class="foot-links" aria-label="Navigasi footer">', false)
                ->assertSee('class="foot-bottom"', false)
                ->assertSeeText('Dinas Kesehatan Provinsi Jawa Timur. Jatim ©');
        }
    }
}
