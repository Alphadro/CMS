<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Media;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class ApplicationCategoriesApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\CmsRoleSeeder::class);
    }

    public function test_application_categories_are_validated_saved_and_exposed_publicly(): void
    {
        $author = $this->author();
        $prayers = $this->category('application', 'دعاها', 'prayers');
        $generic = $this->category('content', 'عمومی', 'general');
        $audioOnly = $this->category('audio', 'صوت', 'audio-only');
        $inactive = $this->category('application', 'غیرفعال', 'inactive', false);

        // Wrong scope and inactive categories are rejected.
        $payload = ['locale' => 'fa', 'title' => 'دعای کمیل', 'slug' => 'komeil', 'status' => 'published'];
        $this->actingAs($author)->postJson('/api/v1/admin/applications', $payload + ['category_ids' => [$audioOnly->id]])
            ->assertUnprocessable()->assertJsonValidationErrors(['category_ids']);
        $this->actingAs($author)->postJson('/api/v1/admin/applications', $payload + ['category_ids' => [$inactive->id]])
            ->assertUnprocessable()->assertJsonValidationErrors(['category_ids']);
        $this->assertDatabaseCount('applications', 0);

        $created = $this->actingAs($author)->postJson('/api/v1/admin/applications', $payload + [
            'category_ids' => [$prayers->id, $generic->id],
        ])->assertCreated();
        $this->assertEqualsCanonicalizing([$prayers->id, $generic->id], $created->json('data.category_ids'));

        $this->getJson('/api/v1/public/applications/komeil?locale=fa')
            ->assertOk()
            ->assertJsonCount(2, 'data.categories')
            ->assertJsonFragment(['slug' => 'prayers', 'name' => 'دعاها']);

        // Updating without category_ids keeps them; an empty list clears them.
        $id = $created->json('data.id');
        $this->actingAs($author)->patchJson('/api/v1/admin/applications/'.$id, ['locale' => 'fa', 'version' => '2'])
            ->assertOk()->assertJsonCount(2, 'data.category_ids');
        $this->actingAs($author)->patchJson('/api/v1/admin/applications/'.$id, ['locale' => 'fa', 'category_ids' => []])
            ->assertOk()->assertJsonCount(0, 'data.category_ids');
    }

    public function test_public_applications_can_be_filtered_by_category_slug(): void
    {
        $author = $this->author();
        $prayers = $this->category('application', 'دعاها', 'prayers');
        $tools = $this->category('application', 'ابزارها', 'tools');

        $this->application($author, 'one', 'published', [$prayers->id]);
        $this->application($author, 'two', 'published', [$tools->id]);
        $this->application($author, 'three', 'published', []);
        $this->application($author, 'draft', 'draft', [$prayers->id]);

        $this->getJson('/api/v1/public/applications?locale=fa&category=prayers')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.slug', 'one');
        $this->getJson('/api/v1/public/applications?locale=fa&category=missing')
            ->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/public/applications?locale=fa')
            ->assertOk()->assertJsonCount(3, 'data');
    }

    public function test_public_categories_list_only_active_localized_categories(): void
    {
        $this->category('application', 'دعاها', 'prayers');
        $this->category('audio', 'مداحی', 'maddahi');
        $this->category('application', 'غیرفعال', 'hidden', false);
        $english = Category::query()->create(['scope' => 'application', 'position' => 9, 'is_active' => true]);
        $english->translations()->create(['locale' => 'en', 'name' => 'Only English', 'slug' => 'only-english']);

        $all = $this->getJson('/api/v1/public/categories?locale=fa')->assertOk()->assertJsonCount(2, 'data');
        $this->assertEqualsCanonicalizing(['prayers', 'maddahi'], collect($all->json('data'))->pluck('slug')->all());

        $this->getJson('/api/v1/public/categories?locale=fa&scope=audio')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.slug', 'maddahi');
        $this->getJson('/api/v1/public/categories?locale=en')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.slug', 'only-english');
        $this->getJson('/api/v1/public/categories')->assertUnprocessable();
    }

    public function test_application_detail_lists_other_published_applications_with_icons(): void
    {
        $author = $this->author();
        $icon = Media::query()->create([
            'disk' => 'public', 'path' => 'tests/'.Str::uuid().'-icon.png', 'original_name' => 'icon.png',
            'mime_type' => 'image/png', 'size' => 100, 'uploaded_by' => $author->getKey(),
        ]);

        $this->application($author, 'current', 'published', [], $icon->id);
        $this->application($author, 'other-a', 'published', [], $icon->id);
        $this->application($author, 'other-b', 'published', []);
        $this->application($author, 'hidden', 'draft', []);

        $related = $this->getJson('/api/v1/public/applications/current?locale=fa')
            ->assertOk()->assertJsonCount(2, 'data.related_applications');

        $slugs = collect($related->json('data.related_applications'))->pluck('slug')->all();
        $this->assertEqualsCanonicalizing(['other-a', 'other-b'], $slugs);
        $withIcon = collect($related->json('data.related_applications'))->firstWhere('slug', 'other-a');
        $this->assertSame($icon->id, $withIcon['icon']['id']);
    }

    public function test_audio_video_list_can_be_filtered_by_category_slug(): void
    {
        $author = $this->author();
        $nava = $this->category('content', 'نوا', 'nava');
        $clip = $this->category('content', 'کلیپ', 'clip');
        $audio = Media::query()->create([
            'disk' => 'public', 'path' => 'tests/'.Str::uuid().'-a.mp3', 'original_name' => 'a.mp3',
            'mime_type' => 'audio/mpeg', 'size' => 100, 'uploaded_by' => $author->getKey(),
        ]);

        foreach ([['one', $nava], ['two', $clip]] as [$slug, $category]) {
            $this->actingAs($author)->postJson('/api/v1/admin/audio-video-content', [
                'type' => 'audio', 'locale' => 'fa', 'title' => $slug, 'slug' => $slug, 'media_id' => $audio->id,
                'status' => 'published', 'category_ids' => [$category->id],
            ])->assertCreated();
        }

        $this->getJson('/api/v1/public/audio-video?locale=fa&category=nava')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.slug', 'one');
        $this->getJson('/api/v1/public/audio-video?locale=fa')->assertOk()->assertJsonCount(2, 'data');
    }

    private function application(User $author, string $slug, string $status, array $categoryIds, ?int $iconId = null): void
    {
        $payload = ['locale' => 'fa', 'title' => $slug, 'slug' => $slug, 'status' => $status, 'category_ids' => $categoryIds];
        if ($iconId !== null) {
            $payload['media'] = [['media_id' => $iconId, 'role' => 'icon']];
        }
        $this->actingAs($author)->postJson('/api/v1/admin/applications', $payload)->assertCreated();
    }

    private function category(string $scope, string $name, string $slug, bool $active = true): Category
    {
        $category = Category::query()->create(['scope' => $scope, 'position' => 1, 'is_active' => $active]);
        $category->translations()->create(['locale' => 'fa', 'name' => $name, 'slug' => $slug]);

        return $category;
    }

    private function author(): User
    {
        $user = User::query()->create([
            'name' => 'Author',
            'email' => 'author-'.Str::uuid().'@example.org',
            'password' => 'ValidPassword123',
            'role' => UserRole::Author,
            'is_active' => true,
        ]);
        $user->roles()->attach(Role::query()->where('normalized_name', mb_strtoupper(UserRole::Author->value))->firstOrFail());

        return $user;
    }
}
