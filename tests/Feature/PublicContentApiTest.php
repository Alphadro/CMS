<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Application;
use App\Models\Category;
use App\Models\Content;
use App\Models\Media;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class PublicContentApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\CmsRoleSeeder::class);
    }

    public function test_public_pages_expose_only_published_translation_for_requested_locale(): void
    {
        $author = $this->author();
        $published = $this->content($author, 'page', 'published-page', 'published', 'fa');
        $this->content($author, 'page', 'draft-page', 'draft', 'fa');
        $this->content($author, 'page', 'english-page', 'published', 'en');

        $this->getJson('/api/v1/public/pages?locale=fa')
            ->assertOk()->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.slug', 'published-page');

        $this->getJson('/api/v1/public/pages/draft-page?locale=fa')->assertNotFound();
        $this->getJson('/api/v1/public/pages/published-page?locale=en')->assertNotFound();
        $this->getJson('/api/v1/public/pages/published-page?locale=fa')
            ->assertOk()->assertJsonPath('data.id', $published->getKey());
    }

    public function test_public_application_listing_detail_and_related_content_hide_drafts(): void
    {
        $author = $this->author();
        $appContent = $this->content($author, 'application', 'public-app', 'published', 'fa');
        $application = $appContent->application()->create([
            'developer_name' => 'AFPedia', 'version' => '1.0.0', 'platforms' => ['android'],
        ]);
        $applicationTranslation = $application->translations()->create([
            'locale' => 'fa',
            'description' => 'توضیح عمومی',
            'prayer_text' => 'متن فارسی دعا',
            'technical_info' => ['minimum_os' => 'Android 10'],
        ]);
        $application->translations()->create([
            'locale' => 'en',
            'prayer_text' => 'English prayer text',
        ]);
        $application->translations()->create([
            'locale' => 'ur',
            'prayer_text' => 'اردو دعا',
        ]);
        $application->storeRatings()->create([
            'store' => 'google_play', 'rating' => 4.8, 'total_votes' => 120,
            'source_url' => 'https://play.google.com/store/apps/details?id=org.example.app',
        ]);
        $applicationTranslation->experiences()->create([
            'display_name' => 'کاربر نمونه', 'source_store' => 'google_play',
            'rating' => 5, 'body' => 'تجربه مثبت', 'is_active' => true,
        ]);
        $applicationTranslation->faqs()->create([
            'question' => 'چگونه نصب کنم؟', 'answer' => 'از فروشگاه دریافت کنید.', 'is_active' => true,
        ]);
        $applicationTranslation->faqs()->create([
            'question' => 'پرسش غیرفعال', 'answer' => 'نباید نمایش داده شود.', 'is_active' => false,
        ]);
        $applicationTranslation->updates()->create([
            'version' => '1.1.0', 'platform' => 'android', 'title' => 'رفع اشکال',
            'body' => 'چند ایراد برطرف شد.', 'released_at' => '2026-12-01', 'is_active' => true,
        ]);
        $application->downloads()->create([
            'store' => 'official', 'url' => 'https://example.org/download', 'is_active' => true,
        ]);
        $application->downloads()->create([
            'store' => 'hidden', 'url' => 'https://example.org/hidden', 'is_active' => false,
        ]);

        $audio = $this->content($author, 'audio', 'public-audio', 'published', 'fa');
        $audio->linkedApplications()->attach($application->getKey());
        $draftAudio = $this->content($author, 'audio', 'draft-audio', 'draft', 'fa');
        $draftAudio->linkedApplications()->attach($application->getKey());

        $this->getJson('/api/v1/public/applications?locale=fa')
            ->assertOk()->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.slug', 'public-app')
            ->assertJsonCount(1, 'data.0.downloads');

        $this->getJson('/api/v1/public/applications/public-app?locale=fa')
            ->assertOk()
            ->assertJsonPath('data.id', $application->getKey())
            ->assertJsonPath('data.technical_info.minimum_os', 'Android 10')
            ->assertJsonPath('data.store_ratings.0.store', 'google_play')
            ->assertJsonPath('data.experiences.0.display_name', 'کاربر نمونه')
            ->assertJsonCount(1, 'data.faqs')
            ->assertJsonPath('data.updates.0.version', '1.1.0')
            ->assertJsonPath('data.prayer_text', 'متن فارسی دعا')
            ->assertJsonCount(3, 'data.prayer_translations')
            ->assertJsonPath('data.prayer_translations.0.locale', 'fa')
            ->assertJsonPath('data.prayer_translations.1.locale', 'ur')
            ->assertJsonPath('data.prayer_translations.2.locale', 'en');

        $this->getJson('/api/v1/public/applications/public-app/content?locale=fa')
            ->assertOk()->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.slug', 'public-audio');
    }

    public function test_application_report_form_stores_submission_and_admin_can_resolve_it(): void
    {
        $author = $this->author();
        $content = $this->content($author, 'application', 'reportable-app', 'published', 'fa');
        $content->translations()->create([
            'locale' => 'en', 'title' => 'Reportable App', 'slug' => 'reportable-app-en',
            'status' => 'published', 'published_at' => now(),
        ]);
        $application = $content->application()->create([]);
        $application->translations()->create(['locale' => 'fa']);

        $submitted = $this->postJson('/api/v1/public/applications/reportable-app-en/reports', [
            'locale' => 'en',
            'type' => 'error',
            'name' => 'کاربر',
            'email' => 'user@example.org',
            'message' => 'هنگام باز کردن برنامه خطا رخ می‌دهد.',
        ])->assertCreated()
            ->assertJsonPath('data.status', 'received');

        $reportId = $submitted->json('data.id');
        $this->assertDatabaseHas('application_reports', [
            'id' => $reportId, 'application_id' => $application->getKey(),
            'type' => 'error', 'status' => 'pending',
        ]);

        $this->actingAs($author)->getJson('/api/v1/admin/application-reports')
            ->assertOk()
            ->assertJsonPath('data.0.application_title', 'Reportable App')
            ->assertJsonPath('data.0.locale', 'en')
            ->assertJsonPath('data.0.status', 'pending');

        $this->actingAs($author)->getJson('/api/v1/admin/application-reports/'.$reportId)
            ->assertOk()
            ->assertJsonPath('data.id', $reportId)
            ->assertJsonPath('data.application_title', 'Reportable App')
            ->assertJsonPath('data.locale', 'en')
            ->assertJsonPath('data.message', 'هنگام باز کردن برنامه خطا رخ می‌دهد.')
            ->assertJsonPath('data.status', 'pending');

        $this->actingAs($author)->patchJson('/api/v1/admin/application-reports/'.$reportId, [
            'status' => 'resolved',
            'admin_note' => 'در نسخه بعدی اصلاح می‌شود.',
        ])->assertOk()
            ->assertJsonPath('data.status', 'resolved');

        $this->assertDatabaseHas('application_reports', [
            'id' => $reportId, 'status' => 'resolved', 'reviewed_by' => $author->getKey(),
        ]);
    }

    public function test_public_audio_video_list_and_detail_return_only_published_content(): void
    {
        $author = $this->author();
        $media = Media::query()->create([
            'disk' => 'public', 'path' => 'audio/public.mp3', 'original_name' => 'public.mp3',
            'mime_type' => 'audio/mpeg', 'size' => 2048, 'uploaded_by' => $author->getKey(),
        ]);
        $publishedAudio = $this->content($author, 'audio', 'published-track', 'published', 'fa');
        $publishedAudio->media()->attach($media->getKey(), ['role' => 'audio_asset', 'position' => 0]);

        $activeCategory = Category::query()->create(['scope' => 'audio', 'is_active' => true]);
        $activeCategory->translations()->create(['locale' => 'fa', 'name' => 'صوت فعال', 'slug' => 'active-audio']);
        $inactiveCategory = Category::query()->create(['scope' => 'audio', 'is_active' => false]);
        $inactiveCategory->translations()->create(['locale' => 'fa', 'name' => 'صوت غیرفعال', 'slug' => 'inactive-audio']);
        $publishedAudio->categories()->attach([$activeCategory->getKey(), $inactiveCategory->getKey()]);

        $this->content($author, 'video', 'draft-video', 'draft', 'fa');

        $this->getJson('/api/v1/public/audio-video?locale=fa&type=audio')
            ->assertOk()->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.slug', 'published-track')
            ->assertJsonPath('data.0.media.id', $media->getKey())
            ->assertJsonCount(1, 'data.0.categories')
            ->assertJsonPath('data.0.categories.0.slug', 'active-audio');

        $this->getJson('/api/v1/public/audio-video/draft-video?locale=fa')->assertNotFound();
        $this->getJson('/api/v1/public/audio-video/published-track?locale=fa')
            ->assertOk()->assertJsonPath('data.type', 'audio');
    }


    public function test_public_audio_video_prefers_the_playable_asset_over_a_featured_image(): void
    {
        $author = $this->author();
        $cover = Media::query()->create([
            'disk' => 'public', 'path' => 'images/cover.jpg', 'original_name' => 'cover.jpg',
            'mime_type' => 'image/jpeg', 'size' => 1024, 'uploaded_by' => $author->getKey(),
        ]);
        $audio = Media::query()->create([
            'disk' => 'public', 'path' => 'audio/track.mp3', 'original_name' => 'track.mp3',
            'mime_type' => 'audio/mpeg', 'size' => 2048, 'uploaded_by' => $author->getKey(),
        ]);
        $content = $this->content($author, 'audio', 'track-with-cover', 'published', 'fa');
        $content->media()->attach($cover->getKey(), ['role' => 'featured_image', 'position' => 0]);
        $content->media()->attach($audio->getKey(), ['role' => 'audio_asset', 'position' => 1]);

        $this->getJson('/api/v1/public/audio-video/track-with-cover?locale=fa')
            ->assertOk()->assertJsonPath('data.media.id', $audio->getKey())
            ->assertJsonPath('data.media.mime_type', 'audio/mpeg')
            ->assertJsonPath('data.cover_image.id', $cover->getKey())
            ->assertJsonPath('data.cover_image.mime_type', 'image/jpeg');
    }

    public function test_application_related_content_validates_pagination_bounds(): void
    {
        $author = $this->author();
        $appContent = $this->content($author, 'application', 'validated-app', 'published', 'fa');
        $appContent->application()->create([]);

        $this->getJson('/api/v1/public/applications/validated-app/content?locale=fa&per_page=0')
            ->assertUnprocessable();
        $this->getJson('/api/v1/public/applications/validated-app/content?locale=fa&per_page=101')
            ->assertUnprocessable();
    }

    private function author(): User
    {
        $user = User::query()->create([
            'name' => 'Public API Test', 'email' => Str::uuid().'@example.org',
            'password' => 'ValidPassword123', 'role' => UserRole::Author, 'is_active' => true,
        ]);
        $role = Role::query()->where('normalized_name', mb_strtoupper(UserRole::Author->value))->firstOrFail();
        $user->roles()->attach($role);
        return $user;
    }

    private function content(User $author, string $type, string $slug, string $status, string $locale): Content
    {
        $content = Content::query()->create(['type' => $type, 'author_id' => $author->getKey()]);
        $content->translations()->create([
            'locale' => $locale, 'title' => $slug, 'slug' => $slug, 'status' => $status,
            'published_at' => $status === 'published' ? now() : null,
        ]);
        return $content;
    }
}
