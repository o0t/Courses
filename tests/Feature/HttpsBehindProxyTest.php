<?php

namespace Tests\Feature;

use App\Models\User;
use App\Providers\AppServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * The live demo sits behind Cloudflare, which talks to the server over plain HTTP.
 */
class HttpsBehindProxyTest extends TestCase
{
    use RefreshDatabase;

    public function test_redirects_stay_on_https_when_the_proxy_says_so(): void
    {
        $this->actingAs(User::factory()->create())
            ->withHeaders(['X-Forwarded-Proto' => 'https', 'X-Forwarded-Port' => '443'])
            ->from('https://raqeeb.test/account/settings')
            ->put('http://raqeeb.test/account/settings', ['first_name' => ''])
            ->assertRedirect('https://raqeeb.test/account/settings');
    }

    public function test_an_https_app_url_makes_every_link_https(): void
    {
        config(['app.url' => 'https://raqeeb.test']);
        (new AppServiceProvider($this->app))->boot();

        $this->assertStringStartsWith('https://', route('index'));
        $this->assertStringStartsWith('https://', url('/home'));

        URL::forceScheme(null);
    }

    public function test_an_http_app_url_leaves_links_alone(): void
    {
        config(['app.url' => 'http://localhost']);
        (new AppServiceProvider($this->app))->boot();

        $this->assertStringStartsWith('http://', route('index'));
    }
}
