<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CategoryTranslation;
use App\Models\Content;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Database\QueryException;
use Tests\TestCase;

final class CategoryModuleSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_categories_support_localized_names_hierarchy_and_content_assignment(): void
    {
        $manager = User::query()->create([
            'name' => 'CMS Manager',
            'email' => 'category-manager@example.org',
            'password' => 'StrongPassword123',
        ]);

        $parent = Category::query()->create([
            'scope' => 'application',
            'position' => 1,
            'is_active' => true,
        ]);
        $child = Category::query()->create([
            'parent_id' => $parent->id,
            'scope' => 'application',
            'position' => 2,
            'is_active' => true,
        ]);

        CategoryTranslation::query()->create([
            'category_id' => $parent->id,
            'locale' => 'fa',
            'name' => 'نرم‌افزارها',
            'slug' => 'applications',
        ]);
        CategoryTranslation::query()->create([
            'category_id' => $child->id,
            'locale' => 'fa',
            'name' => 'ادعیه',
            'slug' => 'prayers',
        ]);

        $content = Content::query()->create([
            'type' => 'application',
            'author_id' => $manager->id,
        ]);
        $content->categories()->attach($child->id);

        $this->assertSame($parent->id, $child->fresh()->parent->id);
        $this->assertSame($child->id, $parent->fresh()->children->first()->id);
        $this->assertSame('ادعیه', $child->translations()->where('locale', 'fa')->firstOrFail()->name);
        $this->assertSame($child->id, $content->fresh()->categories->first()->id);
        $this->assertSame($content->id, $child->fresh()->contents->first()->id);
    }

    public function test_category_locale_and_slug_are_unique(): void
    {
        $category = Category::query()->create(['scope' => 'content']);
        CategoryTranslation::query()->create([
            'category_id' => $category->id,
            'locale' => 'fa',
            'name' => 'صوت',
            'slug' => 'audio',
        ]);

        $this->expectException(QueryException::class);
        CategoryTranslation::query()->create([
            'category_id' => $category->id,
            'locale' => 'fa',
            'name' => 'ویدئو',
            'slug' => 'video',
        ]);
    }
}
