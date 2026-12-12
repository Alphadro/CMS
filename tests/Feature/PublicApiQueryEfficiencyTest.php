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

/**
 * Guards against N+1 queries: the number of queries of a public list must not
 * grow with the number of items it returns.
 */
final class PublicApiQueryEfficiencyTest extends TestCase
{
    use RefreshDatabase;

    private User $author;

    private Category $category;

    private Media $icon;

    private Media $audio;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\CmsRoleSeeder::class);

        $this->author = User::query()->create([
            'name' => 'Author', 'email' => 'a-'.Str::uuid().'@example.org', 'password' => 'ValidPassword123',
            'role' => UserRole::Author, 'is_active' => true,
        ]);
        $this->author->roles()->attach(Role::query()->where('normalized_name', mb_strtoupper(UserRole::Author->value))->firstOrFail());

        $this->category = Category::query()->create(['scope' => 'content', 'position' => 1, 'is_active' => true]);
        $this->category->translations()->create(['locale' => 'fa', 'name' => 'عمومی', 'slug' => 'general']);

        $this->icon = $this->media('icon.png', 'image/png');
        $this->audio = $this->media('a.mp3', 'audio/mpeg');
    }

    public function test_query_counts_do_not_grow_with_the_number_of_items(): void
    {
        $this->seedItems(2);
        $small = $this->queryCounts();

        $this->seedItems(6, 2);
        $large = $this->queryCounts();

        $this->assertSame($small, $large, 'Public endpoints must not issue per-item queries.');
    }

    /** @return array<string, int> */
    private function queryCounts(): array
    {
        $counts = [];
        foreach ([
            'applications' => '/api/v1/public/applications?locale=fa',
            'application' => '/api/v1/public/applications/app-0?locale=fa',
            'audio-video' => '/api/v1/public/audio-video?locale=fa',
            'categories' => '/api/v1/public/categories?locale=fa',
        ] as $name => $url) {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->getJson($url)->assertOk();
            $counts[$name] = count(DB::getQueryLog());
            DB::disableQueryLog();
        }

        return $counts;
    }

    private function seedItems(int $count, int $offset = 0): void
    {
        for ($i = $offset; $i < $offset + $count; $i++) {
            $this->actingAs($this->author)->postJson('/api/v1/admin/applications', [
                'locale' => 'fa', 'title' => "App $i", 'slug' => "app-$i", 'status' => 'published',
                'category_ids' => [$this->category->id],
                'media' => [['media_id' => $this->icon->id, 'role' => 'icon']],
            ])->assertCreated();

            $this->actingAs($this->author)->postJson('/api/v1/admin/audio-video-content', [
                'type' => 'audio', 'locale' => 'fa', 'title' => "Audio $i", 'slug' => "audio-$i",
                'media_id' => $this->audio->id, 'status' => 'published', 'category_ids' => [$this->category->id],
            ])->assertCreated();
        }
    }

    private function media(string $name, string $mime): Media
    {
        return Media::query()->create([
            'disk' => 'public', 'path' => 'tests/'.Str::uuid().'-'.$name, 'original_name' => $name,
            'mime_type' => $mime, 'size' => 100, 'uploaded_by' => $this->author->getKey(),
        ]);
    }
}
