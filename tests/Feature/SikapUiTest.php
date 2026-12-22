<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SikapUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_validation_errors_are_associated_with_the_inputs(): void
    {
        $this->withSession(['errors' => (new \Illuminate\Support\ViewErrorBag)->put('default', new \Illuminate\Support\MessageBag([
            'email' => 'Email tidak valid.', 'password' => 'Kata sandi wajib diisi.',
        ]))])->get('/login')->assertOk()
            ->assertSee('aria-describedby="email-error"', false)
            ->assertSee('id="email-error"', false)
            ->assertSee('aria-describedby="password-error"', false)
            ->assertSee('id="password-error"', false);
    }

    public function test_login_is_limited_to_ten_attempts_per_minute_with_an_indonesian_notice(): void
    {
        foreach (range(1, 10) as $attempt) {
            $this->post('/login', ['email' => 'tidak-ada@example.test', 'password' => 'salah'])->assertRedirect();
        }
        $this->post('/login', ['email' => 'tidak-ada@example.test', 'password' => 'salah'])
            ->assertStatus(429)->assertHeader('Retry-After')
            ->assertSee('Terlalu banyak percobaan')->assertSee('Kembali ke Halaman Masuk')
            ->assertDontSee('Too Many Requests');
    }

    public function test_login_uses_sikap_brand_and_real_authentication_form(): void
    {
        $this->get('/login')->assertOk()
            ->assertSee('SIKAP')->assertSee('css/sikap.css')
            ->assertSee('name="password"', false)->assertSee('autocomplete="current-password"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('Langsung ke konten')->assertSee('id="main-content" tabindex="-1"', false)
            ->assertDontSee('Pilih akun simulasi')->assertDontSee('demo1@example.test')
            ->assertDontSee('id="appSidebar"', false);
    }

    public function test_landing_retains_system_title_photo_and_real_login_link(): void
    {
        $this->get('/')->assertOk()->assertSee('SIKAP')
            ->assertSee(config('app.name'))->assertSee('images/bkpsdm-bekasi-hd.jpeg')
            ->assertSee(route('login'))->assertDontSee('Prototipe')->assertDontSee('Mode Demo');
    }

    public function test_landing_has_light_theme_feature_band_and_no_demo_controls(): void
    {
        $this->get('/')->assertOk()->assertSee('class="landing-page"', false)
            ->assertSee('css/landing.css')->assertSee('Ringkasan sistem')
            ->assertSee('Progres terpantau')->assertSee('Hasil siap dibaca')
            ->assertDontSee('Created with Figma Make')->assertDontSee('Pilih akun simulasi');
    }

    public function test_landing_reference_typography_keeps_real_links_and_honest_labels(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('<h1>Nilai perilaku kerja rekan, atasan, dan bawahan</h1>', false)
            ->assertSee('<span>dalam satu tempat.</span>', false)->assertDontSee('objektif')
            ->assertSee('BKPSDM Kota Bekasi')->assertSee('Akun dibuat oleh admin perangkat daerah.')
            ->assertSee('Masuk dengan akun pegawai')->assertSee(route('login'))
            ->assertSee('fetchpriority="high"', false)
            ->assertDontSee('Monitoring Real-time')->assertDontSee('Aman &middot;', false);
    }

    public function test_landing_photo_uses_local_hd_asset_with_intrinsic_dimensions(): void
    {
        $this->get('/')->assertOk()->assertSee('class="landing-photo-scene"', false)
            ->assertSee('width="1366" height="768"', false)->assertSee('Foto: BKPSDM Kota Bekasi');
        $image = getimagesize(public_path('images/bkpsdm-bekasi-hd.jpeg'));
        $this->assertSame(1366, $image[0]);
        $this->assertSame(768, $image[1]);
    }
}
