<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string, int}>
     */
    public static function pages(): array
    {
        return [
            'a page' => ['/login', 200],
            'a redirect' => ['/article/create', 302],
            'a missing page' => ['/no-such-page', 404],
        ];
    }

    #[DataProvider('pages')]
    public function test_every_response_carries_the_security_headers(string $path, int $status): void
    {
        $this->get($path)
            ->assertStatus($status)
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }
}
