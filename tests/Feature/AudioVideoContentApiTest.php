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

final class AudioVideoContentApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\CmsRoleSeeder::class);
    }

    public function test_author_can_create_filter_update_publish_and_delete_audio_video_content(): void
    {
        $author = $this->userWithRole(UserRole::Author);
        $audio = $this->media($author, 'audio/mpeg', 'track.mp3');
        $category = Category::query()->create(['scope' => 'content', 'is_active' => true]);
        $applicationOne = $this->application($author, 'linked-app-one');
        $applicationTwo = $this->application($author, 'linked-app-two');

        $created = $this->actingAs($author)->postJson('/api/v1/admin/audio-video-content', [
            'type' => 'audio',
            'locale' => 'fa',
            'title' => 'فایل صوتی',
            'slug' => 'sample-audio',
            'description' => 'توضیحات صوت',
            'media_id' => $audio->getKey(),
            'category_ids' => [$category->getKey()],
            'application_ids' => [$applicationOne->getKey(), $applicationTwo->getKey()],
            'sort_order' => 4,
        ])->assertCreated()
            ->assertJsonPath('data.type', 'audio')
            ->assertJsonPath('data.translations.0.description', 'توضیحات صوت')
            ->assertJsonPath('data.sort_order', 4)
            ->assertJsonCount(2, 'data.application_ids')
            ->assertJsonPath('data.media.id', $audio->getKey());

        $id = $created->json('data.id');
        $translationId = $created->json('data.translations.0.id');

        $this->actingAs($author)->getJson('/api/v1/admin/audio-video-content?type=audio&category_id='.$category->getKey())
            ->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $id);

        $this->actingAs($author)->patchJson('/api/v1/admin/audio-video-content/'.$id, [
            'locale' => 'fa',
            'title' => 'فایل صوتی ویرایش‌شده',
            'slug' => 'sample-audio-updated',
            'status' => 'published',
            'sort_order' => 1,
            'application_ids' => [$applicationTwo->getKey()],
        ])->assertOk()
            ->assertJsonPath('data.translations.0.status', 'published')
            ->assertJsonPath('data.sort_order', 1)
            ->assertJsonCount(1, 'data.application_ids');

        $this->assertDatabaseHas('content_revisions', ['translation_id' => $translationId]);

        $this->actingAs($author)->deleteJson('/api/v1/admin/audio-video-content/'.$id)->assertNoContent();
        $this->assertDatabaseMissing('contents', ['id' => $id]);
        $this->assertDatabaseHas('media', ['id' => $audio->getKey()]);
    }

    public function test_audio_video_filters_apply_status_to_the_requested_locale_translation(): void
    {
        $author = $this->userWithRole(UserRole::Author);
        $content = Content::query()->create([
            'type' => 'audio',
            'author_id' => $author->getKey(),
        ]);
        $content->translations()->create([
            'locale' => 'fa',
            'title' => 'صوت فارسی پیش‌نویس',
            'slug' => 'fa-draft-audio',
            'status' => 'draft',
        ]);
        $content->translations()->create([
            'locale' => 'en',
            'title' => 'Published English audio',
            'slug' => 'en-published-audio',
            'status' => 'published',
            'published_at' => now(),
        ]);

        $this->actingAs($author)->getJson('/api/v1/admin/audio-video-content?locale=fa&status=published')
            ->assertOk()
            ->assertJsonPath('meta.total', 0);

        $this->actingAs($author)->getJson('/api/v1/admin/audio-video-content?locale=en&status=published')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $content->getKey());
    }

    public function test_media_must_match_audio_or_video_content_type(): void
    {
        $author = $this->userWithRole(UserRole::Author);
        $image = $this->media($author, 'image/jpeg', 'cover.jpg');

        $this->actingAs($author)->postJson('/api/v1/admin/audio-video-content', [
            'type' => 'audio',
            'locale' => 'fa',
            'title' => 'محتوای نامعتبر',
            'slug' => 'invalid-audio',
            'media_id' => $image->getKey(),
        ])->assertUnprocessable();

        $this->assertDatabaseMissing('contents', ['type' => 'audio']);
    }

    public function test_audio_video_content_rejects_categories_with_incompatible_scope(): void
    {
        $author = $this->userWithRole(UserRole::Author);
        $audio = $this->media($author, 'audio/mpeg', 'scoped-track.mp3');
        $videoCategory = Category::query()->create(['scope' => 'video', 'is_active' => true]);

        $this->actingAs($author)->postJson('/api/v1/admin/audio-video-content', [
            'type' => 'audio',
            'locale' => 'fa',
            'title' => 'صوت با دسته نامعتبر',
            'slug' => 'audio-with-video-category',
            'media_id' => $audio->getKey(),
            'category_ids' => [$videoCategory->getKey()],
        ])->assertUnprocessable()->assertJsonValidationErrors('category_ids');

        $this->assertDatabaseMissing('contents', [
            'type' => 'audio',
            'author_id' => $author->getKey(),
        ]);
    }

    public function test_content_type_cannot_be_changed_after_creation(): void
    {
        $author = $this->userWithRole(UserRole::Author);
        $audio = $this->media($author, 'audio/mpeg', 'immutable.mp3');
        $created = $this->actingAs($author)->postJson('/api/v1/admin/audio-video-content', [
            'type' => 'audio', 'locale' => 'fa', 'title' => 'صوت', 'slug' => 'immutable-audio',
            'media_id' => $audio->getKey(),
        ])->assertCreated();

        $this->patchJson('/api/v1/admin/audio-video-content/'.$created->json('data.id'), [
            'type' => 'video', 'locale' => 'fa',
        ])->assertUnprocessable();
    }

    public function test_reorder_accepts_only_audio_video_content(): void
    {
        $author = $this->userWithRole(UserRole::Author);
        $page = Content::query()->create(['type' => 'page', 'author_id' => $author->getKey()]);
        $audio = Content::query()->create(['type' => 'audio', 'author_id' => $author->getKey()]);

        $this->actingAs($author)->patchJson('/api/v1/admin/audio-video-content/reorder', [
            'items' => [
                ['id' => $audio->getKey(), 'sort_order' => 2],
                ['id' => $page->getKey(), 'sort_order' => 1],
            ],
        ])->assertUnprocessable();

        $this->actingAs($author)->patchJson('/api/v1/admin/audio-video-content/reorder', [
            'items' => [['id' => $audio->getKey(), 'sort_order' => 7]],
        ])->assertOk();

        $this->assertDatabaseHas('contents', ['id' => $audio->getKey(), 'sort_order' => 7]);
    }

    public function test_endpoints_require_active_content_editor(): void
    {
        $this->getJson('/api/v1/admin/audio-video-content')->assertUnauthorized();
        $manager = $this->userWithRole(UserRole::OrganizationManager);
        $this->actingAs($manager)->getJson('/api/v1/admin/audio-video-content')->assertOk();
        $inactive = $this->userWithRole(UserRole::Author, false);
        $this->actingAs($inactive)->getJson('/api/v1/admin/audio-video-content')->assertForbidden();
    }

    private function application(User $author, string $slug): Application
    {
        $content = Content::query()->create(['type' => 'application', 'author_id' => $author->getKey()]);
        $content->translations()->create(['locale' => 'fa', 'title' => $slug, 'slug' => $slug]);
        return $content->application()->create([]);
    }

    private function media(User $author, string $mime, string $name): Media
    {
        return Media::query()->create([
            'disk' => 'public',
            'path' => 'uploads/'.$name,
            'original_name' => $name,
            'mime_type' => $mime,
            'size' => 1024,
            'uploaded_by' => $author->getKey(),
        ]);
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
        $assignedRole = Role::query()->where('normalized_name', mb_strtoupper($role->value))->firstOrFail();
        $user->roles()->attach($assignedRole);
        return $user;
    }
}
