<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Application\Menus\MenuService;
use App\Models\Content;
use App\Models\ContentTranslation;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class MenuServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_menu_tree_rejects_cross_menu_parent_and_cycles(): void
    {
        $service = new MenuService();
        $menu = Menu::query()->create(['name' => 'Main', 'locale' => 'fa']);
        $otherMenu = Menu::query()->create(['name' => 'Footer', 'locale' => 'fa']);
        $root = MenuItem::query()->create(['menu_id' => $menu->id, 'label' => 'Root']);
        $child = MenuItem::query()->create(['menu_id' => $menu->id, 'label' => 'Child', 'parent_id' => $root->id]);
        $foreign = MenuItem::query()->create(['menu_id' => $otherMenu->id, 'label' => 'Foreign']);

        try {
            $service->changeParent($root, $child->id);
            $this->fail('A menu cycle must be rejected.');
        } catch (ValidationException) {
            $this->assertNull($root->fresh()->parent_id);
        }

        $this->expectException(ValidationException::class);
        $service->changeParent($child, $foreign->id);
    }

    public function test_menu_item_can_only_link_a_translation_in_the_menu_locale(): void
    {
        $service = new MenuService();
        $author = User::query()->create([
            'name' => 'Menu Test Author',
            'email' => 'menu-test-author@example.org',
            'password' => 'StrongPassword123',
        ]);
        $content = Content::query()->create(['type' => 'page', 'author_id' => $author->id]);
        $fa = ContentTranslation::query()->create([
            'content_id' => $content->id,
            'locale' => 'fa',
            'title' => 'صفحه',
            'slug' => 'page-fa',
        ]);
        $en = ContentTranslation::query()->create([
            'content_id' => $content->id,
            'locale' => 'en',
            'title' => 'Page',
            'slug' => 'page-en',
        ]);
        $menu = Menu::query()->create(['name' => 'Main', 'locale' => 'fa']);
        $item = MenuItem::query()->create(['menu_id' => $menu->id, 'label' => 'صفحه']);

        $this->expectException(ValidationException::class);
        $service->setContentTranslation($item, $en->id);
    }
}
