<?php

namespace Tests\Feature;

use Tests\TestCase;

class SikapUiTest extends TestCase
{
    public function test_login_uses_sikap_brand_and_real_authentication_form(): void
    {
        $this->get('/login')->assertOk()
            ->assertSee('SIKAP')->assertSee('css/sikap.css')
            ->assertSee('name="password"', false)->assertSee('autocomplete="current-password"', false)
            ->assertSee('name="_token"', false)
            ->assertDontSee('Pilih akun simulasi')->assertDontSee('demo1@example.test')
            ->assertDontSee('id="appSidebar"', false);
    }

    public function test_landing_retains_system_title_photo_and_real_login_link(): void
    {
        $this->get('/')->assertOk()->assertSee('SIKAP')
            ->assertSee(config('app.name'))->assertSee('images/pemkot-bekasi.jpeg')
            ->assertSee(route('login'))->assertDontSee('Prototipe')->assertDontSee('Mode Demo');
    }
}
