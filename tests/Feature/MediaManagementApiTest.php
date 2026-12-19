<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Content;
use App\Models\Media;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

final class MediaManagementApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\CmsRoleSeeder::class);
        Storage::fake('public');
    }

    public function test_author_can_upload_list_view_and_delete_unattached_media(): void
    {
        $author = $this->userWithRole(UserRole::Author);

        $created = $this->actingAs($author)
            ->post('/api/v1/admin/media', [
                'file' => UploadedFile::fake()->image('cover.png', 640, 480),
            ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.original_name', 'cover.png')
            ->assertJsonPath('data.mime_type', 'image/png')
            ->assertJsonPath('data.uploaded_by', $author->id);

        $id = $created->json('data.id');
        $path = $created->json('data.path');
        Storage::disk('public')->assertExists($path);

        $this->actingAs($author)->getJson('/api/v1/admin/media?kind=image')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $id);

        $this->actingAs($author)->getJson('/api/v1/admin/media/'.$id)
            ->assertOk()
            ->assertJsonPath('data.id', $id);

        $this->actingAs($author)->deleteJson('/api/v1/admin/media/'.$id)->assertNoContent();
        Storage::disk('public')->assertMissing($path);
        $this->assertDatabaseMissing('media', ['id' => $id]);
    }

    public function test_upload_rejects_unsupported_file_types_and_oversized_files(): void
    {
        $author = $this->userWithRole(UserRole::Author);

        $this->actingAs($author)->post('/api/v1/admin/media', [
            'file' => UploadedFile::fake()->createWithContent('payload.exe', 'not an allowed file'),
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('file');

        $this->actingAs($author)->post('/api/v1/admin/media', [
            'file' => UploadedFile::fake()->create('large.pdf', 102401, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('file');

        $this->assertDatabaseCount('media', 0);
    }

    public function test_attached_media_cannot_be_deleted(): void
    {
        $author = $this->userWithRole(UserRole::Author);
        $media = Media::query()->create([
            'disk' => 'public',
            'path' => 'media/attached.png',
            'original_name' => 'attached.png',
            'mime_type' => 'image/png',
            'size' => 100,
            'uploaded_by' => $author->id,
        ]);
        Storage::disk('public')->put($media->path, 'image-bytes');

        $content = Content::query()->create([
            'type' => 'page',
            'author_id' => $author->id,
        ]);
        $content->media()->attach($media->id, ['role' => 'featured_image', 'position' => 0]);

        $this->actingAs($author)->deleteJson('/api/v1/admin/media/'.$media->id)
            ->assertStatus(409)
            ->assertJsonPath('message', 'This media item is referenced by content or site settings and cannot be deleted.');

        Storage::disk('public')->assertExists($media->path);
        $this->assertDatabaseHas('media', ['id' => $media->id]);
    }

    public function test_media_configured_as_site_logo_cannot_be_deleted(): void
    {
        $author = $this->userWithRole(UserRole::Author);
        $media = Media::query()->create([
            'disk' => 'public',
            'path' => 'media/site-logo.png',
            'original_name' => 'site-logo.png',
            'mime_type' => 'image/png',
            'size' => 100,
            'uploaded_by' => $author->id,
        ]);
        Storage::disk('public')->put($media->path, 'image-bytes');
        Setting::query()->create(['key' => 'public.logo_media_id', 'value' => $media->getKey()]);

        $this->actingAs($author)->deleteJson('/api/v1/admin/media/'.$media->getKey())
            ->assertStatus(409);

        Storage::disk('public')->assertExists($media->path);
        $this->assertDatabaseHas('media', ['id' => $media->getKey()]);
    }

    public function test_media_endpoints_require_authentication_and_active_content_editor_role(): void
    {
        $this->getJson('/api/v1/admin/media')->assertUnauthorized();

        $manager = $this->userWithRole(UserRole::OrganizationManager);
        $this->actingAs($manager)->getJson('/api/v1/admin/media')->assertOk();

        $inactiveAuthor = $this->userWithRole(UserRole::Author, false);
        $this->actingAs($inactiveAuthor)->getJson('/api/v1/admin/media')->assertForbidden();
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
