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
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class MenuAndSettingsApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\CmsRoleSeeder::class);
    }

    public function test_menu_can_be_created_updated_and_read_by_the_public_site(): void
    {
        $user = $this->editor();
        $created = $this->actingAs($user)->postJson('/api/v1/admin/menus', [
            'name' => 'main',
            'locale' => 'fa',
            'items' => [
                ['label' => 'خانه', 'url' => '/', 'position' => 0],
                ['label' => 'درباره ما', 'url' => '/about', 'parent_index' => 0, 'position' => 1],
            ],
        ])->assertCreated();
        $this->assertNotNull($created->json('data.items.1.parent_id'));

        $id = $created->json('data.id');
        $this->putJson('/api/v1/admin/menus/'.$id, [
            'name' => 'main',
            'locale' => 'fa',
            'items' => [['label' => 'صفحه اصلی', 'url' => '/', 'position' => 0]],
        ])->assertOk()->assertJsonPath('data.items.0.label', 'صفحه اصلی');

        $this->getJson('/api/v1/public/menus/main/fa')
            ->assertOk()->assertJsonPath('data.items.0.label', 'صفحه اصلی');
    }

    public function test_menu_items_return_in_position_order_with_parents_before_children(): void
    {
        $created = $this->actingAs($this->editor())->postJson('/api/v1/admin/menus', [
            'name' => 'ordered',
            'locale' => 'fa',
            'items' => [
                ['label' => 'والد دوم', 'url' => '/second', 'position' => 20],
                ['label' => 'فرزند والد دوم', 'url' => '/second/child', 'parent_index' => 0, 'position' => 0],
                ['label' => 'والد اول', 'url' => '/first', 'position' => 10],
            ],
        ])->assertCreated();

        $id = $created->json('data.id');
        $this->assertSame(
            ['والد اول', 'والد دوم', 'فرزند والد دوم'],
            array_column($created->json('data.items'), 'label')
        );

        $this->actingAs($this->editor())->getJson('/api/v1/admin/menus/'.$id)
            ->assertOk()
            ->assertJsonPath('data.items.0.label', 'والد اول')
            ->assertJsonPath('data.items.1.label', 'والد دوم')
            ->assertJsonPath('data.items.2.label', 'فرزند والد دوم')
            ->assertJsonPath('data.items.2.parent_id', $created->json('data.items.1.id'));
    }

    public function test_menu_rejects_items_with_both_url_and_content_destinations(): void
    {
        $editor = $this->editor();
        $page = Content::query()->create(['type' => 'page', 'author_id' => $editor->getKey()]);
        $translation = $page->translations()->create([
            'locale' => 'fa', 'title' => 'صفحه', 'slug' => 'menu-target-page', 'status' => 'published',
        ]);

        $this->actingAs($editor)->postJson('/api/v1/admin/menus', [
            'name' => 'ambiguous',
            'locale' => 'fa',
            'items' => [[
                'label' => 'مقصد مبهم',
                'url' => '/custom',
                'content_translation_id' => $translation->getKey(),
            ]],
        ])->assertUnprocessable()->assertJsonValidationErrors('items.0.url');
    }

    public function test_menu_rejects_a_parent_reference_that_is_not_an_earlier_item(): void
    {
        $this->actingAs($this->editor())->postJson('/api/v1/admin/menus', [
            'name' => 'footer',
            'locale' => 'fa',
            'items' => [['label' => 'لینک', 'parent_index' => 1]],
        ])->assertUnprocessable();
    }

    public function test_settings_are_admin_managed_and_only_public_prefixed_values_are_exposed(): void
    {
        $editor = $this->editor();
        $this->actingAs($editor)->putJson('/api/v1/admin/settings', [
            'settings' => ['public.site_name' => 'یافاطمه'],
        ])->assertOk()->assertJsonFragment(['public.site_name' => 'یافاطمه']);

        Setting::query()->create(['key' => 'private.integration_token', 'value' => 'do-not-expose']);

        $this->actingAs($editor)->getJson('/api/v1/admin/settings')
            ->assertOk()
            ->assertJsonFragment(['public.site_name' => 'یافاطمه'])
            ->assertJsonMissing(['private.integration_token' => 'do-not-expose']);

        $this->actingAs($editor)->putJson('/api/v1/admin/settings', [
            'settings' => ['private.integration_token' => 'new-secret'],
        ])->assertUnprocessable();

        $this->getJson('/api/v1/public/settings')
            ->assertOk()
            ->assertJsonPath('data.site_name', 'یافاطمه')
            ->assertJsonMissing(['integration_token' => 'do-not-expose']);
    }


    public function test_public_menu_resolves_published_content_links_and_keeps_nested_items(): void
    {
        $editor = $this->editor();
        $page = Content::query()->create(['type' => 'page', 'author_id' => $editor->getKey()]);
        $translation = $page->translations()->create([
            'locale' => 'fa', 'title' => 'درباره ما', 'slug' => 'about-us',
            'status' => 'published', 'published_at' => now(),
        ]);

        $menu = $this->actingAs($editor)->postJson('/api/v1/admin/menus', [
            'name' => 'main', 'locale' => 'fa',
            'items' => [
                ['label' => 'درباره ما', 'content_translation_id' => $translation->getKey()],
                ['label' => 'زیرصفحه', 'url' => '/sub-page', 'parent_index' => 0],
            ],
        ])->assertCreated();

        $this->getJson('/api/v1/public/menus/main/fa')
            ->assertOk()
            ->assertJsonPath('data.items.0.url', '/pages/about-us')
            ->assertJsonPath('data.items.0.children.0.label', 'زیرصفحه');
    }

    public function test_public_menu_hides_unpublished_link_and_its_children(): void
    {
        $editor = $this->editor();
        $page = Content::query()->create(['type' => 'page', 'author_id' => $editor->getKey()]);
        $translation = $page->translations()->create([
            'locale' => 'fa', 'title' => 'پیش‌نویس', 'slug' => 'draft-page', 'status' => 'draft',
        ]);

        $this->actingAs($editor)->postJson('/api/v1/admin/menus', [
            'name' => 'footer', 'locale' => 'fa',
            'items' => [
                ['label' => 'صفحه پیش‌نویس', 'content_translation_id' => $translation->getKey()],
                ['label' => 'فرزند', 'url' => '/child', 'parent_index' => 0],
            ],
        ])->assertCreated();

        $this->getJson('/api/v1/public/menus/footer/fa')
            ->assertOk()
            ->assertJsonCount(0, 'data.items');
    }

    public function test_menu_rejects_unsafe_javascript_urls(): void
    {
        $this->actingAs($this->editor())->postJson('/api/v1/admin/menus', [
            'name' => 'unsafe', 'locale' => 'fa',
            'items' => [['label' => 'لینک ناامن', 'url' => 'javascript:alert(1)']],
        ])->assertUnprocessable()->assertJsonValidationErrors('items.0.url');
    }

    public function test_public_logo_setting_accepts_only_existing_image_media(): void
    {
        $editor = $this->editor();
        Storage::fake('public');

        $audio = Media::query()->create([
            'disk' => 'public', 'path' => 'media/audio.mp3', 'original_name' => 'audio.mp3',
            'mime_type' => 'audio/mpeg', 'size' => 10, 'uploaded_by' => $editor->getKey(),
        ]);

        $this->actingAs($editor)->putJson('/api/v1/admin/settings', [
            'settings' => ['public.logo_media_id' => $audio->getKey()],
        ])->assertUnprocessable();

        $image = Media::query()->create([
            'disk' => 'public', 'path' => 'media/logo.png', 'original_name' => 'logo.png',
            'mime_type' => 'image/png', 'size' => 10, 'uploaded_by' => $editor->getKey(),
        ]);

        $this->actingAs($editor)->putJson('/api/v1/admin/settings', [
            'settings' => ['public.logo_media_id' => $image->getKey()],
        ])->assertOk();

        $this->getJson('/api/v1/public/settings')
            ->assertOk()
            ->assertJsonPath('data.logo_url', Storage::disk('public')->url('media/logo.png'));
    }

    public function test_null_settings_are_ignored_and_empty_logo_selection_removes_the_logo_setting(): void
    {
        $editor = $this->editor();

        $this->actingAs($editor)->putJson('/api/v1/admin/settings', [
            'settings' => ['public.site_name' => null],
        ])->assertOk();

        $this->assertDatabaseMissing('settings', ['key' => 'public.site_name']);
        Setting::query()->create(['key' => 'public.logo_media_id', 'value' => '123']);

        $this->actingAs($editor)->putJson('/api/v1/admin/settings', [
            'settings' => ['public.logo_media_id' => null],
        ])->assertOk();

        $this->assertDatabaseMissing('settings', ['key' => 'public.logo_media_id']);
    }

    public function test_null_optional_setting_does_not_break_saving_or_overwrite_existing_value(): void
    {
        $editor = $this->editor();

        Setting::query()->create(['key' => 'public.contact_phone', 'value' => '02112345678']);

        $this->actingAs($editor)->putJson('/api/v1/admin/settings', [
            'settings' => [
                'public.contact_phone' => null,
                'public.site_name' => 'یافاطمه',
            ],
        ])->assertOk()
            ->assertJsonPath('data.public.contact_phone', '02112345678')
            ->assertJsonPath('data.public.site_name', 'یافاطمه');

        $this->assertDatabaseHas('settings', [
            'key' => 'public.contact_phone',
            'value' => '02112345678',
        ]);
    }

    private function editor(): User
    {
        $user = User::query()->create([
            'name' => 'CMS Author',
            'email' => Str::uuid().'@example.org',
            'password' => 'ValidPassword123',
            'role' => UserRole::Author,
            'is_active' => true,
        ]);
        $role = Role::query()->where('normalized_name', mb_strtoupper(UserRole::Author->value))->firstOrFail();
        $user->roles()->attach($role);

        return $user;
    }
}
