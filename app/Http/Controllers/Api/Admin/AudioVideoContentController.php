<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Application\Categories\CategoryService;
use App\Application\Content\ContentPublicationService;
use App\Models\Application;
use App\Models\Content;
use App\Models\ContentTranslation;
use App\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

final class AudioVideoContentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'type' => ['sometimes', Rule::in(['audio', 'video'])],
            'locale' => ['sometimes', 'string', 'max:12'],
            'status' => ['sometimes', Rule::in(['draft', 'published'])],
            'category_id' => ['sometimes', 'integer', 'exists:categories,id'],
            'application_id' => ['sometimes', 'integer', 'exists:applications,id'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Content::query()
            ->whereIn('type', ['audio', 'video'])
            ->with(['translations', 'media', 'categories', 'linkedApplications'])
            ->orderBy('sort_order')
            ->orderByDesc('updated_at');

        foreach (['type' => 'type'] as $filter => $column) {
            if (isset($filters[$filter])) {
                $query->where($column, $filters[$filter]);
            }
        }
        if (isset($filters['locale']) || isset($filters['status'])) {
            $query->whereHas('translations', function ($translations) use ($filters): void {
                if (isset($filters['locale'])) {
                    $translations->where('locale', $filters['locale']);
                }
                if (isset($filters['status'])) {
                    $translations->where('status', $filters['status']);
                }
            });
        }
        if (isset($filters['category_id'])) {
            $query->whereHas('categories', fn ($q) => $q->whereKey($filters['category_id']));
        }
        if (isset($filters['application_id'])) {
            $query->whereHas('linkedApplications', fn ($q) => $q->whereKey($filters['application_id']));
        }

        $items = $query->paginate($filters['per_page'] ?? 15);

        return response()->json([
            'data' => $items->getCollection()->map(fn (Content $content) => $this->contentData($content)),
            'meta' => [
                'current_page' => $items->currentPage(),
                'last_page' => $items->lastPage(),
                'per_page' => $items->perPage(),
                'total' => $items->total(),
            ],
        ]);
    }

    public function store(Request $request, ContentPublicationService $publication, CategoryService $categoryService): JsonResponse
    {
        $data = $this->validated($request, true);
        $content = DB::transaction(function () use ($data, $request, $publication, $categoryService): Content {
            $content = Content::query()->create([
                'type' => $data['type'],
                'author_id' => $request->user()->getKey(),
                'sort_order' => $data['sort_order'] ?? 0,
            ]);
            $translation = $content->translations()->create([
                'locale' => $data['locale'],
                'title' => $data['title'],
                'slug' => $data['slug'],
                'excerpt' => $data['description'] ?? null,
                'body' => $data['body'] ?? null,
                'status' => 'draft',
            ]);
            $this->syncRelations($content, $data, $categoryService);
            if (($data['status'] ?? 'draft') === 'published') {
                $publication->publish($translation, $request->user());
            }
            return $content->fresh()->load(['translations', 'media', 'categories', 'linkedApplications']);
        });

        return response()->json(['data' => $this->contentData($content)], 201);
    }

    public function show(int $id): JsonResponse
    {
        $content = Content::query()->whereIn('type', ['audio', 'video'])
            ->with(['translations', 'media', 'categories', 'linkedApplications'])->findOrFail($id);
        return response()->json(['data' => $this->contentData($content)]);
    }

    public function update(Request $request, int $id, ContentPublicationService $publication, CategoryService $categoryService): JsonResponse
    {
        $content = Content::query()->whereIn('type', ['audio', 'video'])
            ->with('translations')->findOrFail($id);
        $data = $this->validated($request, false, $content);

        $content = DB::transaction(function () use ($content, $data, $request, $publication, $categoryService): Content {
            $content->fill(collect($data)->only(['sort_order'])->all())->save();
            $translation = $content->translations()->where('locale', $data['locale'])->first();
            if (! $translation) {
                abort_unless(isset($data['title'], $data['slug']), 422, 'Title and slug are required to create a translation.');
                $translation = $content->translations()->create([
                    'locale' => $data['locale'],
                    'title' => $data['title'],
                    'slug' => $data['slug'],
                    'excerpt' => $data['description'] ?? null,
                    'body' => $data['body'] ?? null,
                    'status' => 'draft',
                ]);
            } else {
                $translation->fill(collect($data)->only(['title', 'slug', 'body'])
                    ->when(array_key_exists('description', $data), fn ($values) => $values->put('excerpt', $data['description']))
                    ->all())->save();
            }

            $this->syncRelations($content, $data, $categoryService);
            if (($data['status'] ?? null) === 'published') {
                $publication->publish($translation->fresh(), $request->user());
            } elseif (($data['status'] ?? null) === 'draft') {
                $publication->unpublish($translation->fresh(), $request->user());
            }
            return $content->fresh()->load(['translations', 'media', 'categories', 'linkedApplications']);
        });

        return response()->json(['data' => $this->contentData($content)]);
    }

    public function destroy(int $id): JsonResponse
    {
        $content = Content::query()->whereIn('type', ['audio', 'video'])->findOrFail($id);
        $content->delete();
        return response()->json([], 204);
    }

    public function reorder(Request $request): JsonResponse
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'integer', 'distinct', 'exists:contents,id'],
            'items.*.sort_order' => ['required', 'integer', 'min:0'],
        ]);

        DB::transaction(function () use ($data): void {
            $ids = collect($data['items'])->pluck('id');
            $found = Content::query()->whereIn('id', $ids)->whereIn('type', ['audio', 'video'])->count();
            abort_unless($found === $ids->count(), 422, 'Every item must be audio or video content.');
            foreach ($data['items'] as $item) {
                Content::query()->whereKey($item['id'])->update(['sort_order' => $item['sort_order']]);
            }
        });

        return response()->json(['message' => 'Content order updated.']);
    }

    private function validated(Request $request, bool $creating, ?Content $content = null): array
    {
        $locale = $request->input('locale');
        $translation = $content?->translations?->firstWhere('locale', $locale);
        $slug = Rule::unique('content_translations')->where('locale', $locale);
        if ($translation) {
            $slug->ignore($translation->getKey());
        }

        return $request->validate([
            'type' => [$creating ? 'required' : 'prohibited', Rule::in(['audio', 'video'])],
            'locale' => ['required', 'string', 'max:12'],
            'title' => [$creating ? 'required' : 'sometimes', 'string', 'max:255'],
            'slug' => [$creating ? 'required' : 'sometimes', 'string', 'max:255', $slug],
            'description' => ['sometimes', 'nullable', 'string'],
            'body' => ['sometimes', 'nullable', 'string'],
            'media_id' => [$creating ? 'required' : 'sometimes', 'integer', 'exists:media,id'],
            'cover_image_id' => ['sometimes', 'nullable', 'integer', Rule::exists('media', 'id')->where(fn ($query) => $query->where('mime_type', 'like', 'image/%'))],
            'category_ids' => ['sometimes', 'array'],
            'category_ids.*' => ['integer', 'distinct', 'exists:categories,id'],
            'application_ids' => ['sometimes', 'array'],
            'application_ids.*' => ['integer', 'distinct', 'exists:applications,id'],
            'status' => ['sometimes', Rule::in(['draft', 'published'])],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ]);
    }

    private function syncRelations(Content $content, array $data, CategoryService $categoryService): void
    {
        if (isset($data['media_id'])) {
            $media = Media::query()->lockForUpdate()->findOrFail($data['media_id']);
            $expectedPrefix = $content->type === 'audio' ? 'audio/' : 'video/';
            abort_unless(str_starts_with((string) $media->mime_type, $expectedPrefix), 422, 'Selected media type does not match the content type.');
            $content->media()->newPivotStatement()->where('content_id', $content->getKey())->whereIn('role', ['audio_asset', 'video_asset'])->delete();
            $content->media()->attach($media->getKey(), [
                'role' => $content->type === 'audio' ? 'audio_asset' : 'video_asset',
                'position' => 0,
            ]);
        }

        if (array_key_exists('cover_image_id', $data)) {
            $content->media()->newPivotStatement()->where('content_id', $content->getKey())->where('role', 'featured_image')->delete();
            if ($data['cover_image_id'] !== null) {
                $cover = Media::query()->lockForUpdate()->findOrFail($data['cover_image_id']);
                abort_unless(str_starts_with((string) $cover->mime_type, 'image/'), 422, 'Cover must be an image.');
                $content->media()->attach($cover->getKey(), ['role' => 'featured_image', 'position' => 0]);
            }
        }

        if (array_key_exists('category_ids', $data)) {
            $categoryService->syncContentCategories($content, $data['category_ids']);
        }
        if (array_key_exists('application_ids', $data)) {
            $ids = $data['application_ids'];
            $validCount = Application::query()->whereIn('id', $ids)
                ->whereHas('content', fn ($q) => $q->where('type', 'application'))->count();
            abort_unless($validCount === count($ids), 422, 'Selected applications are invalid.');
            $content->linkedApplications()->sync($ids);
        }
    }

    private function contentData(Content $content): array
    {
        $asset = $content->media->first(fn (Media $media) => in_array($media->pivot->role, ['audio_asset', 'video_asset'], true));
        $cover = $content->media->first(fn (Media $media) => $media->pivot->role === 'featured_image');
        return [
            'id' => $content->getKey(),
            'type' => $content->type,
            'author_id' => $content->author_id,
            'sort_order' => $content->sort_order,
            'translations' => $content->translations->map(fn (ContentTranslation $translation) => [
                'id' => $translation->getKey(),
                'locale' => $translation->locale,
                'title' => $translation->title,
                'slug' => $translation->slug,
                'description' => $translation->excerpt,
                'body' => $translation->body,
                'status' => $translation->status,
                'published_at' => $translation->published_at?->toISOString(),
            ])->values(),
            'cover_image' => $cover ? [
                'id' => $cover->getKey(), 'original_name' => $cover->original_name,
                'mime_type' => $cover->mime_type, 'size' => $cover->size,
                'url' => Storage::disk($cover->disk)->url($cover->path),
            ] : null,
            'media' => $asset ? [
                'id' => $asset->getKey(),
                'original_name' => $asset->original_name,
                'mime_type' => $asset->mime_type,
                'size' => $asset->size,
                'url' => Storage::disk($asset->disk)->url($asset->path),
            ] : null,
            'category_ids' => $content->categories->modelKeys(),
            'application_ids' => $content->linkedApplications->modelKeys(),
            'created_at' => $content->created_at?->toISOString(),
            'updated_at' => $content->updated_at?->toISOString(),
        ];
    }
}
