<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Application\Categories\CategoryService;
use App\Models\Category;
use App\Models\Content;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class CategoryServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_rejects_self_parent_and_parent_cycles(): void
    {
        $service = new CategoryService();
        $first = Category::query()->create(['scope' => 'application']);
        $second = Category::query()->create(['scope' => 'application', 'parent_id' => $first->id]);

        try {
            $service->changeParent($first, $first->id);
            $this->fail('A category must not be its own parent.');
        } catch (ValidationException) {
            $this->assertNull($first->fresh()->parent_id);
        }

        try {
            $service->changeParent($first, $second->id);
            $this->fail('A parent cycle must be rejected.');
        } catch (ValidationException) {
            $this->assertNull($first->fresh()->parent_id);
        }
    }

    public function test_it_rejects_parent_with_a_different_scope(): void
    {
        $service = new CategoryService();
        $parent = Category::query()->create(['scope' => 'audio']);
        $child = Category::query()->create(['scope' => 'video']);

        $this->expectException(ValidationException::class);
        $service->changeParent($child, $parent->id);
    }

    public function test_it_rejects_inactive_or_incompatible_categories_for_content(): void
    {
        $service = new CategoryService();
        $content = $this->createApplicationContent();
        $inactive = Category::query()->create(['scope' => 'application', 'is_active' => false]);
        $wrongScope = Category::query()->create(['scope' => 'audio', 'is_active' => true]);

        foreach ([$inactive, $wrongScope] as $category) {
            try {
                $service->syncContentCategories($content, [$category->id]);
                $this->fail('Inactive or incompatible categories must be rejected.');
            } catch (ValidationException) {
                $this->assertCount(0, $content->fresh()->categories);
            }
        }
    }

    public function test_it_assigns_matching_and_generic_active_categories(): void
    {
        $service = new CategoryService();
        $content = $this->createApplicationContent();
        $specific = Category::query()->create(['scope' => 'application', 'is_active' => true]);
        $generic = Category::query()->create(['scope' => 'content', 'is_active' => true]);

        $service->syncContentCategories($content, [$specific->id, $generic->id]);

        $this->assertEqualsCanonicalizing(
            [$specific->id, $generic->id],
            $content->fresh()->categories->modelKeys()
        );
    }

    private function createApplicationContent(): Content
    {
        $author = User::query()->create([
            'name' => 'Category Test Author',
            'email' => 'category-service-author@example.org',
            'password' => 'StrongPassword123',
        ]);

        return Content::query()->create([
            'type' => 'application',
            'author_id' => $author->id,
        ]);
    }
}
