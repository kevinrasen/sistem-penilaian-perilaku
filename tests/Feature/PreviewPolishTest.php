<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PreviewPolishTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_banner_and_noindex_appear_only_in_demo_mode(): void
    {
        config(['app.demo' => false]);
        $this->get('/')->assertOk()->assertDontSee('Mode demo')->assertHeaderMissing('X-Robots-Tag')
            ->assertDontSee('name="robots"', false);
        $this->get('/login')->assertOk()->assertDontSee('Mode demo');

        config(['app.demo' => true]);
        $this->get('/')->assertOk()->assertSee('Mode demo')
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get('/login')->assertOk()->assertSee('Mode demo')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_pages_link_the_favicon(): void
    {
        $this->get('/')->assertSee('favicon.svg', false);
        $this->get('/login')->assertSee('favicon.svg', false);
        $this->assertGreaterThan(0, filesize(public_path('favicon.ico')));
    }

    public function test_missing_page_is_explained_in_indonesian(): void
    {
        config(['app.demo' => true]);
        $this->get('/halaman-yang-tidak-ada')->assertNotFound()
            ->assertSee('Halaman tidak ditemukan')->assertSee('Kembali ke Beranda')
            ->assertDontSee('Not Found')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_expired_form_is_explained_in_indonesian(): void
    {
        // Pengujian biasanya melewati CSRF; route khusus ini memaksa 419 seperti formulir yang kedaluwarsa.
        Route::get('/_uji-419', fn () => abort(419))->middleware('web');

        $this->get('/_uji-419')->assertStatus(419)
            ->assertSee('Halaman sudah kedaluwarsa')->assertSee('Masuk Kembali')
            ->assertDontSee('Page Expired');
    }

    public function test_server_error_page_is_indonesian_and_independent_of_the_layout(): void
    {
        config(['app.debug' => false]);
        Route::get('/_uji-500', fn () => throw new \RuntimeException('uji'))->middleware('web');

        $this->get('/_uji-500')->assertStatus(500)
            ->assertSee('Terjadi gangguan pada sistem')->assertDontSee('Server Error')
            ->assertDontSee('css/sikap.css');
    }
}
