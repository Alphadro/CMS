<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Media;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

final class ContentRelationshipIntegrityTest extends TestCase
{
    use RefreshDatabase;

    private User $author;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed(\Database\Seeders\CmsRoleSeeder::class);
        $this->author = User::query()->create([
            'name' => 'Author', 'email' => 'a-'.Str::uuid().'@example.org', 'password' => 'ValidPassword123',
            'role' => UserRole::Author, 'is_active' => true,
        ]);
        $this->author->roles()->attach(Role::query()->where('normalized_name', mb_strtoupper(UserRole::Author->value))->firstOrFail());
    }

    public function test_deleting_an_application_removes_its_relations_but_keeps_shared_content_and_files(): void
    {
        [$appId, $audioId, $iconId, $categoryId] = $this->buildGraph();
        $contentId = DB::table('applications')->where('id', $appId)->value('content_id');

        $this->actingAs($this->author)->deleteJson('/api/v1/admin/applications/'.$appId)->assertNoContent();

        $this->assertDatabaseMissing('applications', ['id' => $appId]);
        $this->assertDatabaseMissing('contents', ['id' => $contentId]);
        $this->assertDatabaseMissing('content_translations', ['content_id' => $contentId]);
        $this->assertDatabaseMissing('content_applications', ['application_id' => $appId]);
        $this->assertDatabaseMissing('content_media', ['content_id' => $contentId]);
        $this->assertDatabaseMissing('content_categories', ['content_id' => $contentId]);
        $this->assertDatabaseMissing('application_downloads', ['application_id' => $appId]);

        // The audio item, the category and the media files survive.
        $this->assertDatabaseHas('contents', ['id' => $audioId]);
        $this->assertDatabaseHas('categories', ['id' => $categoryId]);
        $this->assertDatabaseHas('media', ['id' => $iconId]);
        $this->artisan('cms:check-integrity')->assertSuccessful();
    }

    public function test_deleting_audio_content_removes_links_but_keeps_applications_and_categories(): void
    {
        [$appId, $audioId, , $categoryId] = $this->buildGraph();

        $this->actingAs($this->author)->deleteJson('/api/v1/admin/audio-video-content/'.$audioId)->assertNoContent();

        $this->assertDatabaseMissing('content_applications', ['content_id' => $audioId]);
        $this->assertDatabaseMissing('content_categories', ['content_id' => $audioId]);
        $this->assertDatabaseMissing('content_media', ['content_id' => $audioId]);
        $this->assertDatabaseHas('applications', ['id' => $appId]);
        $this->assertDatabaseHas('categories', ['id' => $categoryId]);
        $this->artisan('cms:check-integrity')->assertSuccessful();
    }

    public function test_integrity_command_passes_on_consistent_data(): void
    {
        $this->buildGraph();

        $this->artisan('cms:check-integrity')
            ->expectsOutputToContain('No integrity problems found.')
            ->assertSuccessful();
    }

    public function test_integrity_command_reports_broken_data(): void
    {
        [$appId, $audioId, $iconId] = $this->buildGraph();
        $contentId = DB::table('applications')->where('id', $appId)->value('content_id');

        // 1) a published translation without a publication date
        DB::table('content_translations')->where('content_id', $contentId)->update(['published_at' => null]);
        // 2) a media record whose file disappeared
        $icon = Media::query()->findOrFail($iconId);
        Storage::disk($icon->disk)->delete($icon->path);
        // 3) audio content that lost its media file link
        DB::table('content_media')->where('content_id', $audioId)->delete();
        // 4) application content without an application record
        DB::table('applications')->where('id', $appId)->delete();

        $this->artisan('cms:check-integrity')
            ->expectsOutputToContain('Integrity problems found.')
            ->assertFailed();
    }

    /** @return array{0:int,1:int,2:int,3:int} application id, audio content id, icon media id, category id */
    private function buildGraph(): array
    {
        $category = Category::query()->create(['scope' => 'content', 'position' => 1, 'is_active' => true]);
        $category->translations()->create(['locale' => 'fa', 'name' => 'عمومی', 'slug' => 'general']);
        $icon = $this->media('icon.png', 'image/png');
        $audio = $this->media('a.mp3', 'audio/mpeg');

        $appId = $this->actingAs($this->author)->postJson('/api/v1/admin/applications', [
            'locale' => 'fa', 'title' => 'App', 'slug' => 'app', 'status' => 'published',
            'category_ids' => [$category->id],
            'media' => [['media_id' => $icon->id, 'role' => 'icon']],
            'downloads' => [['store' => 'direct', 'platform' => 'android', 'label' => 'Direct', 'url' => 'https://example.org/app.apk']],
        ])->assertCreated()->json('data.id');

        $audioId = $this->actingAs($this->author)->postJson('/api/v1/admin/audio-video-content', [
            'type' => 'audio', 'locale' => 'fa', 'title' => 'Audio', 'slug' => 'audio', 'media_id' => $audio->id,
            'status' => 'published', 'application_ids' => [$appId], 'category_ids' => [$category->id],
        ])->assertCreated()->json('data.id');

        return [$appId, $audioId, $icon->id, $category->id];
    }

    private function media(string $name, string $mime): Media
    {
        $path = 'tests/'.Str::uuid().'-'.$name;
        Storage::disk('public')->put($path, 'x');

        return Media::query()->create([
            'disk' => 'public', 'path' => $path, 'original_name' => $name,
            'mime_type' => $mime, 'size' => 1, 'uploaded_by' => $this->author->getKey(),
        ]);
    }
}
