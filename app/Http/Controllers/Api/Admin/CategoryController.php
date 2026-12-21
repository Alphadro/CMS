<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Application\Categories\CategoryService;
use App\Models\Category;
use App\Models\Content;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class CategoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'scope' => ['sometimes', Rule::in(['content', 'application', 'audio', 'video'])],
            'is_active' => ['sometimes', 'boolean'],
            'locale' => ['sometimes', 'string', 'max:12'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        $query = Category::query()->with(['translations', 'parent.translations', 'children.translations'])
            ->orderBy('position')->orderBy('id');
        if (isset($filters['scope'])) $query->where('scope', $filters['scope']);
        if (array_key_exists('is_active', $filters)) $query->where('is_active', $filters['is_active']);
        if (isset($filters['locale'])) $query->whereHas('translations', fn ($q) => $q->where('locale', $filters['locale']));
        $items = $query->paginate($filters['per_page'] ?? 25);
        return response()->json([
            'data' => $items->getCollection()->map(fn (Category $category) => $this->data($category)),
            'meta' => ['current_page' => $items->currentPage(), 'last_page' => $items->lastPage(), 'per_page' => $items->perPage(), 'total' => $items->total()],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validateData($request, true);
        $category = DB::transaction(function () use ($data): Category {
            $category = Category::query()->create([
                'parent_id' => $data['parent_id'] ?? null, 'scope' => $data['scope'] ?? 'content',
                'position' => $data['position'] ?? 0, 'is_active' => $data['is_active'] ?? true,
            ]);
            $category->translations()->create([
                'locale' => $data['locale'], 'name' => $data['name'], 'slug' => $data['slug'],
                'description' => $data['description'] ?? null,
            ]);
            return $category->fresh()->load(['translations', 'parent.translations', 'children.translations']);
        });
        return response()->json(['data' => $this->data($category)], 201);
    }

    public function show(int $id): JsonResponse
    {
        $category = Category::query()->with(['translations', 'parent.translations', 'children.translations'])->findOrFail($id);
        return response()->json(['data' => $this->data($category)]);
    }

    public function update(Request $request, int $id, CategoryService $categoryService): JsonResponse
    {
        $category = Category::query()->with('translations')->findOrFail($id);
        $data = $this->validateData($request, false, $category);
        $category = DB::transaction(function () use ($category, $data, $categoryService): Category {
            $category->fill(collect($data)->only(['scope', 'position', 'is_active'])->all())->save();
            if (array_key_exists('parent_id', $data)) {
                $categoryService->changeParent(
                    $category,
                    $data['parent_id'] === null ? null : (int) $data['parent_id']
                );
            }
            $translation = $category->translations()->where('locale', $data['locale'])->first();
            if (! $translation) {
                abort_unless(isset($data['name'], $data['slug']), 422, 'Name and slug are required to add a translation.');
                $category->translations()->create([
                    'locale' => $data['locale'], 'name' => $data['name'], 'slug' => $data['slug'],
                    'description' => $data['description'] ?? null,
                ]);
            } else {
                $translation->fill(collect($data)->only(['name', 'slug', 'description'])->all())->save();
            }
            return $category->fresh()->load(['translations', 'parent.translations', 'children.translations']);
        });
        return response()->json(['data' => $this->data($category)]);
    }

    public function destroy(int $id): JsonResponse
    {
        $deleted = DB::transaction(function () use ($id): bool {
            $category = Category::query()->lockForUpdate()->findOrFail($id);

            if ($category->contents()->exists() || $category->children()->exists()) {
                return false;
            }

            $category->delete();

            return true;
        });

        if (! $deleted) {
            return response()->json([
                'message' => 'Categories assigned to content or containing child categories cannot be deleted.',
            ], 409);
        }

        return response()->json([], 204);
    }

    public function syncContents(Request $request, int $id, CategoryService $categoryService): JsonResponse
    {
        $category = Category::query()->findOrFail($id);
        $data = $request->validate([
            'content_ids' => ['required', 'array'],
            'content_ids.*' => ['required', 'integer', 'distinct', 'exists:contents,id'],
        ]);
        $categoryService->syncCategoryContents($category, $data['content_ids']);
        return response()->json(['message' => 'Category content relations updated.']);
    }

    public function contents(Request $request, int $id): JsonResponse
    {
        $category = Category::query()->findOrFail($id);
        $filters = $request->validate([
            'type' => ['sometimes', 'string', 'max:32'],
            'status' => ['sometimes', Rule::in(['draft', 'published'])],
            'locale' => ['sometimes', 'string', 'max:12'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        $query = $category->contents()->with('translations')->orderBy('contents.id');
        if (isset($filters['type'])) $query->where('contents.type', $filters['type']);
        if (isset($filters['locale']) || isset($filters['status'])) {
            $query->whereHas('translations', function ($translations) use ($filters): void {
                if (isset($filters['locale'])) $translations->where('locale', $filters['locale']);
                if (isset($filters['status'])) $translations->where('status', $filters['status']);
            });
        }
        $items = $query->paginate($filters['per_page'] ?? 15);
        return response()->json([
            'data' => $items->getCollection()->map(fn (Content $content) => [
                'id' => $content->getKey(), 'type' => $content->type,
                'translations' => $content->translations->map(fn ($t) => [
                    'id' => $t->getKey(), 'locale' => $t->locale, 'title' => $t->title, 'slug' => $t->slug, 'status' => $t->status,
                ])->values(),
            ]),
            'meta' => ['current_page' => $items->currentPage(), 'last_page' => $items->lastPage(), 'per_page' => $items->perPage(), 'total' => $items->total()],
        ]);
    }

    private function validateData(Request $request, bool $creating, ?Category $category = null): array
    {
        $locale = $request->input('locale');
        $translation = $category?->translations?->firstWhere('locale', $locale);
        $slug = Rule::unique('category_translations')->where('locale', $locale);
        if ($translation) $slug->ignore($translation->getKey());
        $data = $request->validate([
            'locale' => ['required', 'string', 'max:12'],
            'name' => [$creating ? 'required' : 'sometimes', 'string', 'max:160'],
            'slug' => [$creating ? 'required' : 'sometimes', 'string', 'max:180', $slug],
            'description' => ['sometimes', 'nullable', 'string'],
            'parent_id' => ['sometimes', 'nullable', 'integer', 'exists:categories,id', ...($category ? [Rule::notIn([$category->getKey()])] : [])],
            'scope' => ['sometimes', Rule::in(['content', 'application', 'audio', 'video'])],
            'position' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $targetScope = $data['scope'] ?? $category?->scope ?? 'content';
        $parentId = array_key_exists('parent_id', $data) ? $data['parent_id'] : $category?->parent_id;

        if ($parentId !== null) {
            $parent = Category::query()->findOrFail($parentId);
            if ($parent->scope !== $targetScope) {
                throw ValidationException::withMessages([
                    'parent_id' => ['Parent and child categories must have the same scope.'],
                ]);
            }
        }

        if ($category && $targetScope !== $category->scope
            && $category->children()->where('scope', '!=', $targetScope)->exists()) {
            throw ValidationException::withMessages([
                'scope' => ['A category scope cannot change while it has children with a different scope.'],
            ]);
        }

        if ($category && $targetScope !== $category->scope && $targetScope !== 'content'
            && $category->contents()->where('type', '!=', $targetScope)->exists()) {
            throw ValidationException::withMessages([
                'scope' => ['A category scope cannot change while it is assigned to incompatible content types.'],
            ]);
        }

        return $data;
    }

    private function data(Category $category): array
    {
        return [
            'id' => $category->getKey(), 'parent_id' => $category->parent_id, 'scope' => $category->scope,
            'position' => $category->position, 'is_active' => $category->is_active,
            'translations' => $category->translations->map(fn ($t) => [
                'id' => $t->getKey(), 'locale' => $t->locale, 'name' => $t->name, 'slug' => $t->slug, 'description' => $t->description,
            ])->values(),
            'created_at' => $category->created_at?->toISOString(), 'updated_at' => $category->updated_at?->toISOString(),
        ];
    }
}
