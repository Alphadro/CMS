<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class PublicSiteExtrasTest extends TestCase
{
    use RefreshDatabase;

    public function test_sitemap_robots_and_contact_render(): void
    {
        $this->get('/sitemap.xml')->assertOk()->assertSee('/applications', false);
        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap:');
        $this->get('/contact')->assertOk();
    }

    public function test_disabled_module_is_hidden(): void
    {
        config(['cms.disabled_modules' => ['pages']]);
        $this->getJson('/api/v1/public/pages?locale=fa')->assertNotFound();
        $this->getJson('/api/v1/public/applications?locale=fa')->assertOk();
    }
}
