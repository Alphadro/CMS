<?php

declare(strict_types=1);

namespace App\Application\Categories;

use App\Models\Category;
use App\Models\Content;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CategoryService
{
    public function changeParent(Category $category, ?int $parentId): Category
    {
        return DB::transaction(function () use ($category, $parentId): Category {
            $lockedCategory = Category::query()->lockForUpdate()->findOrFail($category->getKey());

            if ($parentId === null) {
                $lockedCategory->parent_id = null;
                $lockedCategory->save();

                return $lockedCategory->refresh();
            }

            $parent = Category::query()->lockForUpdate()->findOrFail($parentId);

            if ($parent->is($lockedCategory)) {
                throw ValidationException::withMessages([
                    'parent_id' => 'A category cannot be its own parent.',
                ]);
            }

            if ($parent->scope !== $lockedCategory->scope) {
                throw ValidationException::withMessages([
                    'parent_id' => 'Parent and child categories must have the same scope.',
                ]);
            }

            $ancestorId = $parent->parent_id;
            $visited = [(string) $lockedCategory->getKey() => true];

            while ($ancestorId !== null) {
                $key = (string) $ancestorId;

                if (isset($visited[$key])) {
                    throw ValidationException::withMessages([
                        'parent_id' => 'The selected parent would create a category cycle.',
                    ]);
                }

                $visited[$key] = true;
                $ancestorId = Category::query()->whereKey($ancestorId)->value('parent_id');
            }

            $lockedCategory->parent_id = $parent->getKey();
            $lockedCategory->save();

            return $lockedCategory->refresh();
        });
    }

    /**
     * Replace all category assignments for a content record.
     *
     * The generic "content" scope is available to every content type;
     * specialized scopes must match the content type exactly.
     *
     * @param array<int, int> $categoryIds
     */
    public function syncContentCategories(Content $content, array $categoryIds): void
    {
        $ids = array_values(array_unique(array_map('intval', $categoryIds)));

        if (count($ids) !== count($categoryIds) || array_filter($ids, fn (int $id): bool => $id < 1) !== []) {
            throw ValidationException::withMessages([
                'category_ids' => 'Category IDs must be unique positive integers.',
            ]);
        }

        DB::transaction(function () use ($content, $ids): void {
            $lockedContent = Content::query()->lockForUpdate()->findOrFail($content->getKey());

            if ($ids === []) {
                $lockedContent->categories()->sync([]);

                return;
            }

            $categories = Category::query()
                ->whereIn('id', $ids)
                ->lockForUpdate()
                ->get();

            if ($categories->count() !== count($ids)) {
                throw ValidationException::withMessages([
                    'category_ids' => 'One or more selected categories do not exist.',
                ]);
            }

            foreach ($categories as $category) {
                if (! $category->is_active) {
                    throw ValidationException::withMessages([
                        'category_ids' => 'Inactive categories cannot be assigned to content.',
                    ]);
                }

                if ($category->scope !== 'content' && $category->scope !== $lockedContent->type) {
                    throw ValidationException::withMessages([
                        'category_ids' => 'A selected category is not compatible with this content type.',
                    ]);
                }
            }

            $lockedContent->categories()->sync($ids);
        });
    }
    /**
     * Replace all content assignments for a category after validating the
     * category's active state and compatibility with every selected content type.
     *
     * @param array<int, int> $contentIds
     */
    public function syncCategoryContents(Category $category, array $contentIds): void
    {
        $ids = array_values(array_unique(array_map('intval', $contentIds)));

        if (count($ids) !== count($contentIds) || array_filter($ids, fn (int $id): bool => $id < 1) !== []) {
            throw ValidationException::withMessages([
                'content_ids' => 'Content IDs must be unique positive integers.',
            ]);
        }

        DB::transaction(function () use ($category, $ids): void {
            $lockedCategory = Category::query()->lockForUpdate()->findOrFail($category->getKey());

            if (! $lockedCategory->is_active && $ids !== []) {
                throw ValidationException::withMessages([
                    'content_ids' => 'Inactive categories cannot be assigned to content.',
                ]);
            }

            $contents = Content::query()->whereIn('id', $ids)->lockForUpdate()->get();

            if ($contents->count() !== count($ids)) {
                throw ValidationException::withMessages([
                    'content_ids' => 'One or more selected content records do not exist.',
                ]);
            }

            foreach ($contents as $content) {
                if ($lockedCategory->scope !== 'content' && $lockedCategory->scope !== $content->type) {
                    throw ValidationException::withMessages([
                        'content_ids' => 'The category scope is not compatible with every selected content type.',
                    ]);
                }
            }

            $lockedCategory->contents()->sync($ids);
        });
    }

}
