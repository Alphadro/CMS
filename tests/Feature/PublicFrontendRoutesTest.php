<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

final class PublicFrontendRoutesTest extends TestCase
{
    public function test_public_homepage_renders_with_external_assets(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('css/public-site.css')
            ->assertSee('js/public-site.js')
            ->assertSee('id="contact-link"', false)
            ->assertSee('id="footer-email"', false)
            ->assertSee('id="activities"', false)
            ->assertSee('id="latest-cards"', false)
            ->assertSee('id="application-cards"', false)
            ->assertSee('id="media-cards"', false)
            ->assertSee('id="contact"', false)
            ->assertDontSee('mailto:info@yafateme.com');
    }

    public function test_public_content_sections_render_listing_and_detail_routes(): void
    {
        foreach ([
            '/pages',
            '/pages/about',
            '/applications',
            '/applications/sample-app',
            '/audio-video',
            '/audio-video/sample-track',
        ] as $uri) {
            $this->get($uri)
                ->assertOk()
                ->assertSee('css/public-site.css')
                ->assertSee('js/public-content.js')
                ->assertSee('footer-contact')
                ->assertDontSee('mailto:info@yafateme.com');
        }
    }

    public function test_robots_and_sitemap_are_public(): void
    {
        $this->get('/robots.txt')
            ->assertOk()
            ->assertSee('Sitemap:', false)
            ->assertSee('Disallow: /admin', false);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee('<urlset', false)
            ->assertSee('/applications', false);
    }
}
