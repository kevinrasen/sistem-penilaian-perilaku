<?php

namespace Tests\Feature;

use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    public function test_every_response_carries_security_headers_without_the_php_version(): void
    {
        foreach (['/login', '/halaman-tidak-ada'] as $path) {
            $response = $this->get($path);
            $response->assertHeader('X-Frame-Options', 'DENY')
                ->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
                ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()')
                ->assertHeaderMissing('X-Powered-By')
                ->assertHeaderMissing('Strict-Transport-Security');
        }
    }

    public function test_hsts_is_sent_only_over_https(): void
    {
        $this->get('https://localhost/login')->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }
}
