<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Application;
use App\Models\ApplicationDownload;
use App\Models\ApplicationTranslation;
use App\Models\Content;
use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ApplicationModuleSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_application_is_attached_to_generic_content_and_supports_localized_details(): void
    {
        $author = $this->createManagerUser();
        $content = Content::query()->create([
            'type' => 'application',
            'author_id' => $author->id,
        ]);

        $application = Application::query()->create([
            'content_id' => $content->id,
            'developer_name' => 'Ya Fatemeh',
            'version' => '1.0.0',
            'package_identifier' => 'org.yafatemeh.app',
            'platforms' => ['android'],
            'installation_count' => 1200,
        ]);

        $translation = ApplicationTranslation::query()->create([
            'application_id' => $application->id,
            'locale' => 'fa',
            'description' => 'توضیحات برنامه',
            'prayer_text' => 'متن دعا',
            'technical_info' => ['min_android' => '8.0'],
        ]);

        $this->assertSame($application->id, $content->fresh()->application->id);
        $this->assertSame('Ya Fatemeh', $application->fresh()->developer_name);
        $this->assertSame('توضیحات برنامه', $application->translations()->where('locale', 'fa')->firstOrFail()->description);
        $this->assertSame('8.0', $translation->fresh()->technical_info['min_android']);
    }

    public function test_application_download_links_can_be_ordered_and_enabled_individually(): void
    {
        $author = $this->createManagerUser();
        $content = Content::query()->create([
            'type' => 'application',
            'author_id' => $author->id,
        ]);
        $application = Application::query()->create(['content_id' => $content->id]);

        ApplicationDownload::query()->create([
            'application_id' => $application->id,
            'store' => 'google_play',
            'url' => 'https://play.google.com/store/apps/details?id=org.yafatemeh.app',
            'position' => 2,
        ]);
        ApplicationDownload::query()->create([
            'application_id' => $application->id,
            'store' => 'direct',
            'url' => 'https://example.org/app.apk',
            'position' => 1,
            'is_active' => false,
        ]);

        $downloads = $application->downloads()->get();

        $this->assertCount(2, $downloads);
        $this->assertSame('direct', $downloads->first()->store);
        $this->assertFalse($downloads->first()->is_active);
        $this->assertSame('google_play', $downloads->last()->store);
    }

    public function test_application_media_can_be_assigned_roles_and_order(): void
    {
        $author = $this->createManagerUser();
        $content = Content::query()->create([
            'type' => 'application',
            'author_id' => $author->id,
        ]);
        $application = Application::query()->create(['content_id' => $content->id]);

        $icon = Media::query()->create([
            'disk' => 'public',
            'path' => 'applications/icon.png',
            'original_name' => 'icon.png',
            'mime_type' => 'image/png',
            'size' => 1024,
            'uploaded_by' => $author->id,
        ]);
        $screenshot = Media::query()->create([
            'disk' => 'public',
            'path' => 'applications/screenshot.png',
            'original_name' => 'screenshot.png',
            'mime_type' => 'image/png',
            'size' => 2048,
            'uploaded_by' => $author->id,
        ]);

        $content->media()->attach($screenshot->id, ['role' => 'screenshot', 'position' => 2]);
        $content->media()->attach($icon->id, ['role' => 'icon', 'position' => 1]);

        $media = $application->content->media()->get();

        $this->assertCount(2, $media);
        $this->assertSame('icon', $media->first()->pivot->role);
        $this->assertSame('screenshot', $media->last()->pivot->role);
    }

    private function createManagerUser(): User
    {
        return User::query()->create([
            'name' => 'CMS Manager',
            'email' => 'manager-' . uniqid() . '@example.org',
            'password' => 'StrongPassword123',
        ]);
    }
}
