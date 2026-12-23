<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Links to the site are shared on LinkedIn and WhatsApp, so they need a card and must open in the chosen language.
 */
class SocialSharingTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_carry_a_share_card_with_an_existing_image(): void
    {
        foreach (['/', '/login'] as $page) {
            $this->get($page)
                ->assertOk()
                ->assertSee('<meta property="og:title" content="Raqeeb Courses | ', false)
                ->assertSee('<meta property="og:image" content="'.asset('images/social-card.png').'">', false);
        }

        $this->assertSame([1200, 627], array_slice(getimagesize(public_path('images/social-card.png')), 0, 2));
    }

    public function test_a_shared_link_opens_in_arabic_and_stays_arabic(): void
    {
        $this->get('/?lang=ar')->assertSee('dir="rtl"', false)->assertSee('content="دورات رقيب | ', false);
        $this->get('/courses')->assertSee('dir="rtl"', false);
    }

    public function test_an_unknown_language_is_ignored(): void
    {
        $this->get('/?lang=xx')->assertOk()->assertSee('dir="ltr"', false);
        $this->get('/?lang[]=ar')->assertOk()->assertSee('dir="ltr"', false);
    }

    public function test_changing_the_language_returns_to_this_site_only(): void
    {
        $this->get('/lan/ar', ['referer' => 'https://www.linkedin.com/feed/'])->assertRedirect(route('index'));
        $this->get('/lan/ar', ['referer' => url('/courses')])->assertRedirect(url('/courses'));
        $this->get('/lan/en', ['referer' => url('/?lang=ar')])->assertRedirect(route('index'));
    }
}
