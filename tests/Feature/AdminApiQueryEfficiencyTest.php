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
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

/** The admin lists must not run per-row queries either, and the lookup indexes must exist. */
final class AdminApiQueryEfficiencyTest extends TestCase
{
    use RefreshDatabase;

    private User $author;

    private Media $icon;

    private Media $audio;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\CmsRoleSeeder::class);
        $this->author = User::query()->create([
            'name' => 'Author', 'email' => 'a-'.Str::uuid().'@example.org', 'password' => 'ValidPassword123',
            'role' => UserRole::Author, 'is_active' => true,
        ]);
        $this->author->roles()->attach(Role::query()->where('normalized_name', mb_strtoupper(UserRole::Author->value))->firstOrFail());

        $this->icon = $this->media('icon.png', 'image/png');
        $this->audio = $this->media('a.mp3', 'audio/mpeg');
        $this->category = $this->category(0);
    }

    public function test_admin_list_query_counts_do_not_grow_with_the_number_of_rows(): void
    {
        $this->seedRows(2);
        $small = $this->queryCounts();

        $this->seedRows(6, 2);
        $large = $this->queryCounts();

        $this->assertSame($small, $large, 'Admin list endpoints must not issue per-row queries.');
    }

    public function test_lookup_indexes_exist(): void
    {
        $this->assertTrue(Schema::hasIndex('contents', ['type', 'sort_order']));
        $this->assertTrue(Schema::hasIndex('content_applications', ['application_id']));
        $this->assertTrue(Schema::hasIndex('content_media', ['media_id']));
        $this->assertTrue(Schema::hasIndex('content_revisions', ['translation_id']));
    }

    /** @return array<string, int> */
    private function queryCounts(): array
    {
        $counts = [];
        foreach ([
            'applications' => '/api/v1/admin/applications',
            'audio-video' => '/api/v1/admin/audio-video-content',
            'pages' => '/api/v1/admin/pages',
            'categories' => '/api/v1/admin/categories',
            'media' => '/api/v1/admin/media',
        ] as $name => $url) {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->actingAs($this->author)->getJson($url)->assertOk();
            $counts[$name] = count(DB::getQueryLog());
            DB::disableQueryLog();
        }

        return $counts;
    }

    private function seedRows(int $count, int $offset = 0): void
    {
        for ($i = $offset; $i < $offset + $count; $i++) {
            $this->actingAs($this->author)->postJson('/api/v1/admin/applications', [
                'locale' => 'fa', 'title' => "App $i", 'slug' => "app-$i", 'status' => 'published',
                'category_ids' => [$this->category->id],
                'media' => [['media_id' => $this->icon->id, 'role' => 'icon']],
                'downloads' => [['store' => 'direct', 'platform' => 'android', 'label' => 'D', 'url' => 'https://example.org/a.apk']],
            ])->assertCreated();

            $this->actingAs($this->author)->postJson('/api/v1/admin/audio-video-content', [
                'type' => 'audio', 'locale' => 'fa', 'title' => "Audio $i", 'slug' => "audio-$i",
                'media_id' => $this->audio->id, 'status' => 'published', 'category_ids' => [$this->category->id],
            ])->assertCreated();

            $this->actingAs($this->author)->postJson('/api/v1/admin/pages', [
                'locale' => 'fa', 'title' => "Page $i", 'slug' => "page-$i", 'status' => 'published',
                'featured_image_id' => $this->icon->id,
            ])->assertCreated();

            $this->category($i + 1);
            $this->media("file-$i.png", 'image/png');
        }
    }

    private function category(int $number): Category
    {
        $category = Category::query()->create(['scope' => 'content', 'position' => $number, 'is_active' => true]);
        $category->translations()->create(['locale' => 'fa', 'name' => "دسته $number", 'slug' => "cat-$number"]);

        return $category;
    }

    private function media(string $name, string $mime): Media
    {
        return Media::query()->create([
            'disk' => 'public', 'path' => 'tests/'.Str::uuid().'-'.$name, 'original_name' => $name,
            'mime_type' => $mime, 'size' => 100, 'uploaded_by' => $this->author->getKey(),
        ]);
    }
}
