<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Content;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class CategoryManagementApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\CmsRoleSeeder::class);
    }

    public function test_category_crud_and_translations(): void
    {
        $user = $this->user();
        $created = $this->actingAs($user)->postJson('/api/v1/admin/categories', [
            'locale' => 'fa', 'name' => 'فرهنگ', 'slug' => 'culture', 'description' => 'توضیح دسته',
            'scope' => 'content', 'position' => 3,
        ])->assertCreated()->assertJsonPath('data.translations.0.name', 'فرهنگ');
        $id = $created->json('data.id');
        $this->patchJson('/api/v1/admin/categories/'.$id, [
            'locale' => 'fa', 'name' => 'فرهنگ و هنر', 'slug' => 'culture-art', 'is_active' => false,
        ])->assertOk()->assertJsonPath('data.is_active', false)
            ->assertJsonPath('data.translations.0.name', 'فرهنگ و هنر');
        $this->getJson('/api/v1/admin/categories')->assertOk()->assertJsonPath('meta.total', 1);
        $this->deleteJson('/api/v1/admin/categories/'.$id)->assertNoContent();
        $this->assertDatabaseMissing('categories', ['id' => $id]);
    }

    public function test_category_rejects_unsupported_scope_values(): void
    {
        $this->actingAs($this->user())->postJson('/api/v1/admin/categories', [
            'locale' => 'fa',
            'name' => 'حوزه نامعتبر',
            'slug' => 'invalid-scope',
            'scope' => 'unknown-module',
        ])->assertUnprocessable()->assertJsonValidationErrors('scope');
    }

    public function test_category_cannot_be_moved_under_one_of_its_descendants(): void
    {
        $user = $this->user();
        $parent = Category::query()->create(['scope' => 'content', 'is_active' => true]);
        $child = Category::query()->create([
            'parent_id' => $parent->getKey(), 'scope' => 'content', 'is_active' => true,
        ]);
        $grandchild = Category::query()->create([
            'parent_id' => $child->getKey(), 'scope' => 'content', 'is_active' => true,
        ]);

        $this->actingAs($user)->patchJson('/api/v1/admin/categories/'.$parent->getKey(), [
            'locale' => 'fa',
            'parent_id' => $grandchild->getKey(),
        ])->assertUnprocessable()->assertJsonValidationErrors('parent_id');

        $this->assertDatabaseHas('categories', [
            'id' => $parent->getKey(),
            'parent_id' => null,
        ]);
    }

    public function test_category_api_rejects_parent_categories_with_a_different_scope(): void
    {
        $user = $this->user();
        $parent = Category::query()->create(['scope' => 'audio', 'is_active' => true]);

        $this->actingAs($user)->postJson('/api/v1/admin/categories', [
            'locale' => 'fa',
            'name' => 'ویدئو',
            'slug' => 'video-category',
            'scope' => 'video',
            'parent_id' => $parent->getKey(),
        ])->assertUnprocessable()->assertJsonValidationErrors('parent_id');

        $child = Category::query()->create([
            'parent_id' => $parent->getKey(),
            'scope' => 'audio',
            'is_active' => true,
        ]);

        $this->actingAs($user)->patchJson('/api/v1/admin/categories/'.$child->getKey(), [
            'locale' => 'fa',
            'scope' => 'video',
        ])->assertUnprocessable()->assertJsonValidationErrors('parent_id');

        $this->assertSame('audio', $child->fresh()->scope);
    }

    public function test_category_assignment_api_rejects_inactive_and_incompatible_categories_atomically(): void
    {
        $user = $this->user();
        $audio = Content::query()->create(['type' => 'audio', 'author_id' => $user->getKey()]);
        $video = Content::query()->create(['type' => 'video', 'author_id' => $user->getKey()]);
        $category = Category::query()->create(['scope' => 'video', 'is_active' => true]);

        $this->actingAs($user)->putJson('/api/v1/admin/categories/'.$category->getKey().'/contents', [
            'content_ids' => [$video->getKey(), $audio->getKey()],
        ])->assertUnprocessable()->assertJsonValidationErrors('content_ids');

        $this->assertDatabaseMissing('content_categories', [
            'category_id' => $category->getKey(),
            'content_id' => $video->getKey(),
        ]);

        $category->forceFill(['is_active' => false])->save();

        $this->actingAs($user)->putJson('/api/v1/admin/categories/'.$category->getKey().'/contents', [
            'content_ids' => [$video->getKey()],
        ])->assertUnprocessable()->assertJsonValidationErrors('content_ids');

        $this->assertDatabaseMissing('content_categories', [
            'category_id' => $category->getKey(),
            'content_id' => $video->getKey(),
        ]);
    }

    public function test_category_scope_cannot_change_when_existing_content_would_become_incompatible(): void
    {
        $user = $this->user();
        $category = Category::query()->create(['scope' => 'video', 'is_active' => true]);
        $video = Content::query()->create(['type' => 'video', 'author_id' => $user->getKey()]);
        $audio = Content::query()->create(['type' => 'audio', 'author_id' => $user->getKey()]);
        $category->contents()->attach($video->getKey());

        $this->actingAs($user)->patchJson('/api/v1/admin/categories/'.$category->getKey(), [
            'locale' => 'fa',
            'scope' => 'audio',
        ])->assertUnprocessable()->assertJsonValidationErrors('scope');

        $this->assertSame('video', $category->fresh()->scope);
        $this->assertDatabaseHas('content_categories', [
            'category_id' => $category->getKey(),
            'content_id' => $video->getKey(),
        ]);
    }

    public function test_category_cannot_be_deleted_while_assigned_or_containing_children(): void
    {
        $user = $this->user();
        $category = Category::query()->create(['scope' => 'content', 'is_active' => true]);
        $content = Content::query()->create(['type' => 'page', 'author_id' => $user->getKey()]);
        $content->categories()->attach($category->getKey());

        $this->actingAs($user)->deleteJson('/api/v1/admin/categories/'.$category->getKey())
            ->assertStatus(409);

        $this->assertDatabaseHas('content_categories', [
            'category_id' => $category->getKey(),
            'content_id' => $content->getKey(),
        ]);

        $parent = Category::query()->create(['scope' => 'content', 'is_active' => true]);
        $child = Category::query()->create(['parent_id' => $parent->getKey(), 'scope' => 'content', 'is_active' => true]);

        $this->deleteJson('/api/v1/admin/categories/'.$parent->getKey())->assertStatus(409);
        $this->assertDatabaseHas('categories', ['id' => $child->getKey(), 'parent_id' => $parent->getKey()]);
    }

    public function test_category_can_be_attached_to_content_and_return_its_contents(): void
    {
        $user = $this->user();
        $category = Category::query()->create(['scope' => 'content', 'is_active' => true]);
        $content = Content::query()->create(['type' => 'audio', 'author_id' => $user->getKey()]);
        $content->translations()->create(['locale' => 'fa', 'title' => 'صوت آزمایشی', 'slug' => 'sample-audio-category', 'status' => 'published']);
        $this->actingAs($user)->putJson('/api/v1/admin/categories/'.$category->getKey().'/contents', [
            'content_ids' => [$content->getKey()],
        ])->assertOk();
        $this->getJson('/api/v1/admin/categories/'.$category->getKey().'/contents?status=published&locale=fa')
            ->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $content->getKey());
    }

    public function test_category_content_filters_apply_status_to_the_requested_locale_translation(): void
    {
        $user = $this->user();
        $category = Category::query()->create(['scope' => 'content', 'is_active' => true]);
        $content = Content::query()->create(['type' => 'page', 'author_id' => $user->getKey()]);
        $content->translations()->create([
            'locale' => 'fa',
            'title' => 'صفحه فارسی پیش‌نویس',
            'slug' => 'fa-draft-page',
            'status' => 'draft',
        ]);
        $content->translations()->create([
            'locale' => 'en',
            'title' => 'Published English page',
            'slug' => 'en-published-page',
            'status' => 'published',
            'published_at' => now(),
        ]);
        $category->contents()->attach($content->getKey());

        $this->actingAs($user)->getJson('/api/v1/admin/categories/'.$category->getKey().'/contents?locale=fa&status=published')
            ->assertOk()
            ->assertJsonPath('meta.total', 0);

        $this->actingAs($user)->getJson('/api/v1/admin/categories/'.$category->getKey().'/contents?locale=en&status=published')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $content->getKey());
    }

    public function test_category_routes_require_content_editor_role(): void
    {
        $this->getJson('/api/v1/admin/categories')->assertUnauthorized();
        $this->actingAs($this->user())->getJson('/api/v1/admin/categories')->assertOk();
    }

    private function user(): User
    {
        $user = User::query()->create([
            'name' => 'Author', 'email' => Str::uuid().'@example.org', 'password' => 'ValidPassword123',
            'role' => UserRole::Author, 'is_active' => true,
        ]);
        $role = Role::query()->where('normalized_name', mb_strtoupper(UserRole::Author->value))->firstOrFail();
        $user->roles()->attach($role);
        return $user;
    }
}
