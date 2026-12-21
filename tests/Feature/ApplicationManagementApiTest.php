<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class ApplicationManagementApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\CmsRoleSeeder::class);
    }

    public function test_author_can_create_list_update_and_delete_an_application(): void
    {
        $author = $this->userWithRole(UserRole::Author);

        $created = $this->actingAs($author)->postJson('/api/v1/admin/applications', [
            'locale' => 'fa',
            'title' => 'اپلیکیشن نمونه',
            'slug' => 'sample-app',
            'description' => 'توضیحات اپلیکیشن',
            'developer_name' => 'AFPedia',
            'version' => '1.0.0',
            'package_identifier' => 'org.example.app',
            'platforms' => ['android', 'ios'],
            'technical_info' => ['minimum_os' => '10'],
            'downloads' => [[
                'store' => 'google_play',
                'platform' => 'android',
                'url' => 'https://play.google.com/store/apps/details?id=org.example.app',
            ]],
        ])->assertCreated()
            ->assertJsonPath('data.translations.0.title', 'اپلیکیشن نمونه')
            ->assertJsonPath('data.application_translations.0.description', 'توضیحات اپلیکیشن')
            ->assertJsonPath('data.downloads.0.store', 'google_play');

        $id = $created->json('data.id');

        $this->actingAs($author)->getJson('/api/v1/admin/applications')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $id);

        $this->actingAs($author)->patchJson('/api/v1/admin/applications/'.$id, [
            'locale' => 'fa',
            'title' => 'اپلیکیشن ویرایش‌شده',
            'slug' => 'sample-app-updated',
            'version' => '1.1.0',
            'downloads' => [],
        ])->assertOk()
            ->assertJsonPath('data.translations.0.title', 'اپلیکیشن ویرایش‌شده')
            ->assertJsonPath('data.application_translations.0.description', 'توضیحات اپلیکیشن')
            ->assertJsonPath('data.version', '1.1.0')
            ->assertJsonCount(0, 'data.downloads');

        $this->actingAs($author)->deleteJson('/api/v1/admin/applications/'.$id)->assertNoContent();
        $this->assertDatabaseMissing('applications', ['id' => $id]);
    }

    public function test_application_list_applies_locale_and_status_to_the_same_translation(): void
    {
        $author = $this->userWithRole(UserRole::Author);

        $draft = $this->actingAs($author)->postJson('/api/v1/admin/applications', [
            'locale' => 'fa', 'title' => 'پیش‌نویس فارسی', 'slug' => 'fa-draft-app',
        ])->assertCreated();

        \App\Models\Content::query()->findOrFail($draft->json('data.content_id'))->translations()->create([
            'locale' => 'en', 'title' => 'Published English', 'slug' => 'en-published-app',
            'status' => 'published', 'published_at' => now(),
        ]);

        $published = $this->actingAs($author)->postJson('/api/v1/admin/applications', [
            'locale' => 'fa', 'title' => 'اپلیکیشن منتشرشده', 'slug' => 'fa-published-app', 'status' => 'published',
        ])->assertCreated();

        $this->actingAs($author)->getJson('/api/v1/admin/applications?locale=fa&status=published')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $published->json('data.id'));
    }

    public function test_application_can_add_localized_details_and_clear_nullable_metrics(): void
    {
        $author = $this->userWithRole(UserRole::Author);

        $created = $this->actingAs($author)->postJson('/api/v1/admin/applications', [
            'locale' => 'fa',
            'title' => 'اپلیکیشن چندزبانه',
            'slug' => 'localized-app',
            'description' => 'توضیح فارسی',
            'prayer_text' => 'متن فارسی',
            'technical_info' => ['minimum_os' => 'Android 10'],
            'installation_count' => 1200,
            'total_votes' => 50,
            'average_rating' => 4.7,
        ])->assertCreated()
            ->assertJsonPath('data.application_translations.0.technical_info.minimum_os', 'Android 10');

        $id = $created->json('data.id');

        $this->actingAs($author)->patchJson('/api/v1/admin/applications/'.$id, [
            'locale' => 'en',
            'title' => 'Multilingual application',
            'slug' => 'localized-app-en',
            'description' => 'English description',
            'prayer_text' => 'English prayer',
            'technical_info' => ['minimum_os' => 'iOS 16'],
            'installation_count' => null,
            'total_votes' => null,
            'average_rating' => null,
        ])->assertOk()
            ->assertJsonFragment(['locale' => 'en'])
            ->assertJsonFragment(['description' => 'English description']);

        $this->assertDatabaseHas('content_translations', [
            'slug' => 'localized-app-en', 'locale' => 'en', 'status' => 'draft',
        ]);
        $this->assertDatabaseHas('application_translations', [
            'application_id' => $id, 'locale' => 'en', 'prayer_text' => 'English prayer',
        ]);
        $this->assertDatabaseHas('applications', [
            'id' => $id, 'installation_count' => null, 'total_votes' => null, 'average_rating' => null,
        ]);
    }

    public function test_external_download_links_require_https_but_direct_downloads_may_use_site_paths(): void
    {
        $author = $this->userWithRole(UserRole::Author);

        $this->actingAs($author)->postJson('/api/v1/admin/applications', [
            'locale' => 'fa', 'title' => 'لینک ناامن', 'slug' => 'unsafe-download',
            'downloads' => [[
                'store' => 'google_play',
                'url' => 'http://play.google.com/store/apps/details?id=org.example.app',
            ]],
        ])->assertUnprocessable()->assertJsonValidationErrors('downloads.0.url');

        $this->actingAs($author)->postJson('/api/v1/admin/applications', [
            'locale' => 'fa', 'title' => 'دانلود مستقیم', 'slug' => 'direct-download',
            'downloads' => [[
                'store' => 'direct',
                'url' => '/downloads/app.apk',
            ]],
        ])->assertCreated()->assertJsonPath('data.downloads.0.url', '/downloads/app.apk');
    }

    public function test_application_details_store_ratings_experiences_faqs_and_updates(): void
    {
        $author = $this->userWithRole(UserRole::Author);

        $created = $this->actingAs($author)->postJson('/api/v1/admin/applications', [
            'locale' => 'fa',
            'title' => 'اپلیکیشن کامل',
            'slug' => 'complete-app-details',
            'store_ratings' => [[
                'store' => 'google_play', 'rating' => 4.6, 'total_votes' => 250,
                'source_url' => 'https://play.google.com/store/apps/details?id=org.example.app',
            ]],
            'experiences' => [[
                'display_name' => 'کاربر نمونه', 'source_store' => 'google_play',
                'rating' => 5, 'body' => 'برنامه بسیار کاربردی است.',
            ]],
            'faqs' => [[
                'question' => 'چگونه برنامه را نصب کنم؟', 'answer' => 'از پیوند دریافت استفاده کنید.',
            ]],
            'updates' => [[
                'version' => '2.1.0', 'platform' => 'android', 'title' => 'بهبود عملکرد',
                'body' => 'چند ایراد برطرف شد.', 'released_at' => '2026-12-01',
            ]],
        ])->assertCreated()
            ->assertJsonPath('data.store_ratings.0.store', 'google_play')
            ->assertJsonPath('data.application_translations.0.experiences.0.display_name', 'کاربر نمونه')
            ->assertJsonPath('data.application_translations.0.faqs.0.question', 'چگونه برنامه را نصب کنم؟')
            ->assertJsonPath('data.application_translations.0.updates.0.version', '2.1.0');

        $id = $created->json('data.id');

        $this->actingAs($author)->patchJson('/api/v1/admin/applications/'.$id, [
            'locale' => 'fa',
            'store_ratings' => [],
            'experiences' => [],
            'faqs' => [],
            'updates' => [],
        ])->assertOk()
            ->assertJsonCount(0, 'data.store_ratings')
            ->assertJsonCount(0, 'data.application_translations.0.experiences')
            ->assertJsonCount(0, 'data.application_translations.0.faqs')
            ->assertJsonCount(0, 'data.application_translations.0.updates');
    }

    public function test_application_store_rating_sources_require_https_and_supported_stores(): void
    {
        $author = $this->userWithRole(UserRole::Author);

        $this->actingAs($author)->postJson('/api/v1/admin/applications', [
            'locale' => 'fa',
            'title' => 'فروشگاه نامعتبر',
            'slug' => 'invalid-rating-store',
            'store_ratings' => [[
                'store' => 'unknown_market',
                'rating' => 4.5,
            ]],
        ])->assertUnprocessable()->assertJsonValidationErrors('store_ratings.0.store');

        $this->actingAs($author)->postJson('/api/v1/admin/applications', [
            'locale' => 'fa',
            'title' => 'منبع ناامن',
            'slug' => 'insecure-rating-source',
            'store_ratings' => [[
                'store' => 'google_play',
                'rating' => 4.5,
                'source_url' => 'http://play.google.com/store/apps/details?id=org.example.app',
            ]],
        ])->assertUnprocessable()->assertJsonValidationErrors('store_ratings.0.source_url');

        $this->actingAs($author)->postJson('/api/v1/admin/applications', [
            'locale' => 'fa',
            'title' => 'منبع امن',
            'slug' => 'secure-rating-source',
            'store_ratings' => [[
                'store' => 'google_play',
                'rating' => 4.5,
                'source_url' => 'https://play.google.com/store/apps/details?id=org.example.app',
            ]],
        ])->assertCreated()
            ->assertJsonPath('data.store_ratings.0.store', 'google_play');
    }

    public function test_application_endpoints_require_authentication_and_active_content_editor(): void
    {
        $this->getJson('/api/v1/admin/applications')->assertUnauthorized();

        $manager = $this->userWithRole(UserRole::OrganizationManager);
        $this->actingAs($manager)->getJson('/api/v1/admin/applications')->assertOk();

        $inactive = $this->userWithRole(UserRole::Author, false);
        $this->actingAs($inactive)->getJson('/api/v1/admin/applications')->assertForbidden();
    }

    public function test_application_slug_is_unique_per_locale_and_can_be_published(): void
    {
        $author = $this->userWithRole(UserRole::Author);
        $payload = [
            'locale' => 'fa',
            'title' => 'اپلیکیشن اول',
            'slug' => 'unique-app',
            'status' => 'published',
        ];

        $created = $this->actingAs($author)->postJson('/api/v1/admin/applications', $payload)
            ->assertCreated()
            ->assertJsonPath('data.translations.0.status', 'published');

        $this->assertDatabaseHas('content_revisions', [
            'translation_id' => $created->json('data.translations.0.id'),
        ]);

        $this->actingAs($author)->postJson('/api/v1/admin/applications', [
            ...$payload,
            'title' => 'اپلیکیشن دوم',
        ])->assertUnprocessable()->assertJsonValidationErrors('slug');
    }

    private function userWithRole(UserRole $role, bool $active = true): User
    {
        $user = User::query()->create([
            'name' => $role->value,
            'email' => Str::lower($role->value).'-'.Str::uuid().'@example.org',
            'password' => 'ValidPassword123',
            'role' => $role,
            'is_active' => $active,
        ]);

        $assignedRole = Role::query()
            ->where('normalized_name', mb_strtoupper($role->value))
            ->firstOrFail();
        $user->roles()->attach($assignedRole);

        return $user;
    }
}
