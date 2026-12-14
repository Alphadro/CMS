<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Media;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class PageManagementApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\CmsRoleSeeder::class);
    }

    public function test_author_can_create_update_list_and_delete_a_page(): void
    {
        $author = $this->userWithRole(UserRole::Author);

        $created = $this->actingAs($author)
            ->postJson('/api/v1/admin/pages', [
                'locale' => 'fa',
                'title' => 'صفحه درباره ما',
                'slug' => 'about-us',
                'excerpt' => 'معرفی مجموعه',
                'body' => 'متن صفحه',
            ])
            ->assertCreated()
            ->assertJsonPath('data.translations.0.title', 'صفحه درباره ما')
            ->assertJsonPath('data.translations.0.status', 'draft');

        $pageId = $created->json('data.id');

        $this->actingAs($author)
            ->getJson('/api/v1/admin/pages')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $pageId);

        $this->actingAs($author)
            ->patchJson('/api/v1/admin/pages/'.$pageId, [
                'locale' => 'fa',
                'title' => 'درباره ما',
                'slug' => 'about',
                'body' => 'متن ویرایش‌شده',
            ])
            ->assertOk()
            ->assertJsonPath('data.translations.0.title', 'درباره ما')
            ->assertJsonPath('data.translations.0.body', 'متن ویرایش‌شده');

        $this->actingAs($author)
            ->deleteJson('/api/v1/admin/pages/'.$pageId)
            ->assertNoContent();

        $this->assertDatabaseMissing('contents', ['id' => $pageId]);
    }

    public function test_page_list_applies_locale_and_status_to_the_same_translation(): void
    {
        $author = $this->userWithRole(UserRole::Author);

        $page = $this->actingAs($author)->postJson('/api/v1/admin/pages', [
            'locale' => 'fa', 'title' => 'صفحه فارسی پیش‌نویس', 'slug' => 'fa-draft-page',
        ])->assertCreated();

        \\App\\Models\\Content::query()->findOrFail($page->json('data.id'))->translations()->create([
            'locale' => 'en', 'title' => 'Published English', 'slug' => 'en-published-page',
            'status' => 'published', 'published_at' => now(),
        ]);

        $publishedFa = $this->actingAs($author)->postJson('/api/v1/admin/pages', [
            'locale' => 'fa', 'title' => 'صفحه فارسی منتشرشده', 'slug' => 'fa-published-page', 'status' => 'published',
        ])->assertCreated();

        $this->actingAs($author)->getJson('/api/v1/admin/pages?locale=fa&status=published')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $publishedFa->json('data.id'));
    }

    public function test_page_can_be_published_and_unpublished_with_revision_history(): void
    {
        $author = $this->userWithRole(UserRole::Author);

        $response = $this->actingAs($author)->postJson('/api/v1/admin/pages', [
            'locale' => 'fa',
            'title' => 'قوانین',
            'slug' => 'rules',
            'body' => 'متن قوانین',
            'status' => 'published',
        ])->assertCreated()->assertJsonPath('data.translations.0.status', 'published');

        $translationId = $response->json('data.translations.0.id');
        $this->assertDatabaseHas('content_translations', [
            'id' => $translationId,
            'status' => 'published',
        ]);
        $this->assertDatabaseHas('content_revisions', [
            'translation_id' => $translationId,
        ]);

        $this->actingAs($author)->patchJson('/api/v1/admin/pages/'.$response->json('data.id'), [
            'locale' => 'fa',
            'status' => 'draft',
        ])->assertOk()->assertJsonPath('data.translations.0.status', 'draft');
    }

    public function test_page_endpoints_require_authentication_and_content_editor_role(): void
    {
        $this->getJson('/api/v1/admin/pages')->assertUnauthorized();

        $manager = $this->userWithRole(UserRole::OrganizationManager);
        $this->actingAs($manager)->getJson('/api/v1/admin/pages')->assertOk();

        $inactiveAuthor = $this->userWithRole(UserRole::Author, false);
        $this->actingAs($inactiveAuthor)->getJson('/api/v1/admin/pages')->assertForbidden();
    }

    public function test_featured_image_must_reference_image_media_on_create_and_update(): void
    {
        $author = $this->userWithRole(UserRole::Author);
        $audio = Media::query()->create([
            'disk' => 'public',
            'path' => 'media/test-track.mp3',
            'original_name' => 'test-track.mp3',
            'mime_type' => 'audio/mpeg',
            'size' => 1024,
            'uploaded_by' => $author->getKey(),
        ]);

        $this->actingAs($author)->postJson('/api/v1/admin/pages', [
            'locale' => 'fa',
            'title' => 'صفحه با تصویر نامعتبر',
            'slug' => 'page-invalid-featured-image',
            'featured_image_id' => $audio->getKey(),
        ])->assertUnprocessable()->assertJsonValidationErrors('featured_image_id');

        $page = $this->actingAs($author)->postJson('/api/v1/admin/pages', [
            'locale' => 'fa',
            'title' => 'صفحه معتبر',
            'slug' => 'page-valid-featured-image',
        ])->assertCreated();

        $this->patchJson('/api/v1/admin/pages/'.$page->json('data.id'), [
            'locale' => 'fa',
            'featured_image_id' => $audio->getKey(),
        ])->assertUnprocessable()->assertJsonValidationErrors('featured_image_id');

        $this->assertDatabaseMissing('content_media', [
            'content_id' => $page->json('data.id'),
            'media_id' => $audio->getKey(),
            'role' => 'featured_image',
        ]);
    }

    public function test_page_slug_must_be_unique_per_locale(): void
    {
        $author = $this->userWithRole(UserRole::Author);
        $payload = ['locale' => 'fa', 'title' => 'صفحه اول', 'slug' => 'same-slug'];

        $this->actingAs($author)->postJson('/api/v1/admin/pages', $payload)->assertCreated();
        $this->actingAs($author)->postJson('/api/v1/admin/pages', [
            'locale' => 'fa', 'title' => 'صفحه دوم', 'slug' => 'same-slug',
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
