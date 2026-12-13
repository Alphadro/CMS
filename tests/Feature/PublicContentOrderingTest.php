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
use Illuminate\Support\Str;
use Tests\TestCase;

final class PublicContentOrderingTest extends TestCase
{
    use RefreshDatabase;

    private User $author;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\CmsRoleSeeder::class);
        $this->author = User::query()->create([
            'name' => 'Author', 'email' => 'a-'.Str::uuid().'@example.org', 'password' => 'ValidPassword123',
            'role' => UserRole::Author, 'is_active' => true,
        ]);
        $this->author->roles()->attach(Role::query()->where('normalized_name', mb_strtoupper(UserRole::Author->value))->firstOrFail());
    }

    public function test_applications_can_be_sorted(): void
    {
        $a = $this->application('alpha', 'Alpha', '2026-01-03');
        $b = $this->application('bravo', 'Bravo', '2026-01-01');
        $c = $this->application('charlie', 'Charlie', '2026-01-02');
        DB::table('applications')->where('id', $a)->update(['view_count' => 5]);
        DB::table('applications')->where('id', $b)->update(['view_count' => 50]);
        DB::table('applications')->where('id', $c)->update(['view_count' => 10]);

        $this->assertSame(['alpha', 'charlie', 'bravo'], $this->slugs('/api/v1/public/applications?locale=fa'));
        $this->assertSame(['alpha', 'charlie', 'bravo'], $this->slugs('/api/v1/public/applications?locale=fa&sort=latest'));
        $this->assertSame(['bravo', 'charlie', 'alpha'], $this->slugs('/api/v1/public/applications?locale=fa&sort=oldest'));
        $this->assertSame(['bravo', 'charlie', 'alpha'], $this->slugs('/api/v1/public/applications?locale=fa&sort=popular'));
        $this->assertSame(['alpha', 'bravo', 'charlie'], $this->slugs('/api/v1/public/applications?locale=fa&sort=title'));

        $this->getJson('/api/v1/public/applications?locale=fa&sort=random')
            ->assertUnprocessable()->assertJsonValidationErrors(['sort']);
    }

    public function test_audio_video_and_application_content_support_sorting_type_and_category_filters(): void
    {
        $app = $this->application('komeil', 'Komeil', '2026-01-01');
        $category = Category::query()->create(['scope' => 'content', 'position' => 1, 'is_active' => true]);
        $category->translations()->create(['locale' => 'fa', 'name' => 'نوا', 'slug' => 'nava']);
        $audioMedia = $this->media('a.mp3', 'audio/mpeg');
        $videoMedia = $this->media('v.mp4', 'video/mp4');

        $this->content('audio', 'zeta', 'Zeta', $audioMedia, '2026-02-01', 20, [$app], [$category->id]);
        $this->content('audio', 'alef', 'Alef', $audioMedia, '2026-03-01', 10, [$app], []);
        $this->content('video', 'clip', 'Clip', $videoMedia, '2026-01-15', 30, [$app], []);
        $this->content('audio', 'hidden', 'Hidden', $audioMedia, null, 0, [$app], [], 'draft');
        $this->content('audio', 'unlinked', 'Unlinked', $audioMedia, '2026-04-01', 5, [], []);

        // Manual order follows sort_order (ascending).
        $this->assertSame(['unlinked', 'alef', 'zeta', 'clip'], $this->slugs('/api/v1/public/audio-video?locale=fa'));
        $this->assertSame(['alef', 'zeta', 'clip'], $this->slugs('/api/v1/public/applications/komeil/content?locale=fa'));
        $this->assertSame(['unlinked', 'alef', 'zeta', 'clip'], $this->slugs('/api/v1/public/audio-video?locale=fa&sort=latest'));
        $this->assertSame(['clip', 'zeta', 'alef', 'unlinked'], $this->slugs('/api/v1/public/audio-video?locale=fa&sort=oldest'));
        $this->assertSame(['alef', 'clip', 'unlinked', 'zeta'], $this->slugs('/api/v1/public/audio-video?locale=fa&sort=title'));

        // Application page filters: type and category, drafts never appear.
        $this->assertSame(['clip'], $this->slugs('/api/v1/public/applications/komeil/content?locale=fa&type=video'));
        $this->assertSame(['zeta'], $this->slugs('/api/v1/public/applications/komeil/content?locale=fa&category=nava'));
        $this->assertSame(['clip', 'zeta', 'alef'], $this->slugs('/api/v1/public/applications/komeil/content?locale=fa&sort=oldest'));
        $this->assertNotContains('hidden', $this->slugs('/api/v1/public/audio-video?locale=fa'));

        $this->getJson('/api/v1/public/applications/komeil/content?locale=fa&type=pdf')
            ->assertUnprocessable()->assertJsonValidationErrors(['type']);
    }

    public function test_content_of_an_unpublished_application_is_not_reachable(): void
    {
        $app = $this->application('secret', 'Secret', '2026-01-01', 'draft');
        $this->content('audio', 'linked', 'Linked', $this->media('a.mp3', 'audio/mpeg'), '2026-02-01', 0, [$app], []);

        $this->getJson('/api/v1/public/applications/secret/content?locale=fa')->assertNotFound();
    }

    public function test_view_counter_increments_without_touching_updated_at_and_is_limited(): void
    {
        $id = $this->application('komeil', 'Komeil', '2026-01-01');
        $before = DB::table('applications')->where('id', $id)->value('updated_at');

        $this->postJson('/api/v1/public/applications/komeil/views?locale=fa')
            ->assertOk()->assertJsonPath('data.view_count', 1);
        $this->postJson('/api/v1/public/applications/komeil/views?locale=fa')
            ->assertOk()->assertJsonPath('data.view_count', 2);
        $this->assertSame($before, DB::table('applications')->where('id', $id)->value('updated_at'));

        $this->getJson('/api/v1/public/applications/komeil?locale=fa')->assertJsonPath('data.view_count', 2);

        $this->application('draft-app', 'Draft', '2026-01-01', 'draft');
        $this->postJson('/api/v1/public/applications/draft-app/views?locale=fa')->assertNotFound();
        $this->postJson('/api/v1/public/applications/komeil/views')->assertUnprocessable();

        config(['cms.rate_limits.application_views' => 1]);
        $this->postJson('/api/v1/public/applications/komeil/views?locale=fa')->assertStatus(429);
    }

    /** @return list<string> */
    private function slugs(string $url): array
    {
        return collect($this->getJson($url)->assertOk()->json('data'))->pluck('slug')->all();
    }

    private function application(string $slug, string $title, string $publishedAt, string $status = 'published'): int
    {
        $id = $this->actingAs($this->author)->postJson('/api/v1/admin/applications', [
            'locale' => 'fa', 'title' => $title, 'slug' => $slug, 'status' => $status,
        ])->assertCreated()->json('data.id');

        if ($status === 'published') {
            $contentId = DB::table('applications')->where('id', $id)->value('content_id');
            DB::table('content_translations')->where('content_id', $contentId)->update(['published_at' => $publishedAt.' 10:00:00']);
        }

        return $id;
    }

    /** @param array<int, int> $applicationIds @param array<int, int> $categoryIds */
    private function content(string $type, string $slug, string $title, Media $media, ?string $publishedAt, int $sortOrder, array $applicationIds, array $categoryIds, string $status = 'published'): int
    {
        $id = $this->actingAs($this->author)->postJson('/api/v1/admin/audio-video-content', [
            'type' => $type, 'locale' => 'fa', 'title' => $title, 'slug' => $slug, 'media_id' => $media->id,
            'status' => $status, 'sort_order' => $sortOrder, 'application_ids' => $applicationIds, 'category_ids' => $categoryIds,
        ])->assertCreated()->json('data.id');

        if ($publishedAt !== null) {
            DB::table('content_translations')->where('content_id', $id)->update(['published_at' => $publishedAt.' 10:00:00']);
        }

        return $id;
    }

    private function media(string $name, string $mime): Media
    {
        return Media::query()->create([
            'disk' => 'public', 'path' => 'tests/'.Str::uuid().'-'.$name, 'original_name' => $name,
            'mime_type' => $mime, 'size' => 100, 'uploaded_by' => $this->author->getKey(),
        ]);
    }
}
