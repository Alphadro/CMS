<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Models\ContentTranslation;
use App\Models\Menu;
use App\Models\MenuItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class MenuController extends Controller
{
    public function index(): JsonResponse
    {
        $menus = Menu::query()->with('items')->orderBy('name')->orderBy('locale')->get();

        return response()->json(['data' => $menus->map(fn (Menu $menu) => $this->menuData($menu))->values()]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validateMenu($request);
        $menu = DB::transaction(function () use ($data): Menu {
            $menu = Menu::query()->create(['name' => $data['name'], 'locale' => $data['locale']]);
            if (array_key_exists('items', $data)) {
                $this->replaceItems($menu, $data['items']);
            }

            return $menu->fresh()->load('items');
        });

        return response()->json(['data' => $this->menuData($menu)], 201);
    }

    public function show(int $id): JsonResponse
    {
        $menu = Menu::query()->with('items')->findOrFail($id);

        return response()->json(['data' => $this->menuData($menu)]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $menu = Menu::query()->with('items')->findOrFail($id);
        $data = $this->validateMenu($request, $menu);
        $menu = DB::transaction(function () use ($menu, $data): Menu {
            $menu->fill(collect($data)->only(['name', 'locale'])->all())->save();
            if (array_key_exists('items', $data)) {
                $this->replaceItems($menu, $data['items']);
            }

            return $menu->fresh()->load('items');
        });

        return response()->json(['data' => $this->menuData($menu)]);
    }

    public function destroy(int $id): JsonResponse
    {
        Menu::query()->findOrFail($id)->delete();

        return response()->json([], 204);
    }

    private function validateMenu(Request $request, ?Menu $menu = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'locale' => [
                'required', 'string', 'max:12',
                Rule::unique('menus')->where(fn ($query) => $query->where('name', $request->input('name')))
                    ->ignore($menu?->getKey()),
            ],
            'items' => ['sometimes', 'array', 'max:200'],
            'items.*.label' => ['required', 'string', 'max:160'],
            'items.*.url' => ['nullable', 'string', 'max:2048'],
            'items.*.content_translation_id' => ['nullable', 'integer', 'exists:content_translations,id'],
            'items.*.position' => ['sometimes', 'integer', 'min:0'],
            'items.*.parent_index' => ['nullable', 'integer', 'min:0'],
        ]);

        foreach ($data['items'] ?? [] as $index => $item) {
            $hasUrl = ($item['url'] ?? null) !== null;
            $hasContent = ($item['content_translation_id'] ?? null) !== null;
            if ($hasUrl === $hasContent) {
                throw ValidationException::withMessages([
                    "items.{$index}.url" => ['Each menu item must have exactly one destination: a URL or a linked content translation.'],
                ]);
            }

            if (($item['url'] ?? null) !== null && ! $this->isSafeUrl($item['url'])) {
                throw ValidationException::withMessages([
                    "items.{$index}.url" => ['Only relative paths and HTTP(S) URLs are allowed.'],
                ]);
            }

            if (($item['content_translation_id'] ?? null) !== null) {
                $translation = ContentTranslation::query()->with('content')->findOrFail($item['content_translation_id']);
                if ($translation->locale !== $data['locale']
                    || ! in_array($translation->content?->type, ['page', 'application', 'audio', 'video'], true)) {
                    throw ValidationException::withMessages([
                        "items.{$index}.content_translation_id" => ['The linked content must use the menu locale and a supported public content type.'],
                    ]);
                }
            }
        }

        return $data;
    }

    private function isSafeUrl(string $url): bool
    {
        if (preg_match('/[\x00-\x1F\x7F]/', $url) === 1 || str_contains($url, '\\')) {
            return false;
        }

        if (str_starts_with($url, '/') && ! str_starts_with($url, '//')) {
            return true;
        }

        $scheme = parse_url($url, PHP_URL_SCHEME);

        return in_array(strtolower((string) $scheme), ['http', 'https'], true);
    }

    private function replaceItems(Menu $menu, array $items): void
    {
        $menu->items()->delete();
        $created = [];

        foreach (array_values($items) as $index => $item) {
            $parentIndex = $item['parent_index'] ?? null;
            if ($parentIndex !== null && (! array_key_exists($parentIndex, $created) || $parentIndex >= $index)) {
                throw ValidationException::withMessages([
                    "items.{$index}.parent_index" => ['A parent must refer to an earlier item in the same menu.'],
                ]);
            }

            $created[$index] = $menu->items()->create([
                'parent_id' => $parentIndex === null ? null : $created[$parentIndex]->getKey(),
                'label' => $item['label'],
                'url' => $item['url'] ?? null,
                'content_translation_id' => $item['content_translation_id'] ?? null,
                'position' => $item['position'] ?? $index,
            ]);
        }
    }

    /**
     * Flatten the menu in preorder: siblings follow their configured position,
     * while every parent stays before its children for the admin editor.
     */
    private function orderedItems($items, ?int $parentId): array
    {
        $siblings = $items->filter(fn (MenuItem $item) => $item->parent_id === $parentId)
            ->sortBy(fn (MenuItem $item) => [$item->position, $item->getKey()]);

        $ordered = [];
        foreach ($siblings as $item) {
            $ordered[] = $item;
            foreach ($this->orderedItems($items, $item->getKey()) as $child) {
                $ordered[] = $child;
            }
        }

        return $ordered;
    }

    private function menuData(Menu $menu): array
    {
        return [
            'id' => $menu->getKey(),
            'name' => $menu->name,
            'locale' => $menu->locale,
            'items' => collect($this->orderedItems($menu->items, null))->map(fn (MenuItem $item) => [
                'id' => $item->getKey(),
                'parent_id' => $item->parent_id,
                'label' => $item->label,
                'url' => $item->url,
                'content_translation_id' => $item->content_translation_id,
                'position' => $item->position,
            ])->values(),
            'created_at' => $menu->created_at?->toISOString(),
            'updated_at' => $menu->updated_at?->toISOString(),
        ];
    }
}
