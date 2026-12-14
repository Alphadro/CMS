<?php

declare(strict_types=1);

namespace App\\Http\\Controllers\\Api\\Admin;

use App\\Application\\Content\\ContentPublicationService;
use Illuminate\\Routing\\Controller;
use App\\Models\\Content;
use App\\Models\\ContentTranslation;
use Illuminate\\Http\\JsonResponse;
use Illuminate\\Http\\Request;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Validation\\Rule;

final class PageController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'locale' => ['sometimes', 'string', 'max:12'],
            'status' => ['sometimes', Rule::in(['draft', 'published'])],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Content::query()
            ->where('type', 'page')
            ->with(['translations', 'media'])
            ->latest('updated_at');

        if (isset($validated['locale']) || isset($validated['status'])) {
            $query->whereHas('translations', function ($translations) use ($validated): void {
                if (isset($validated['locale'])) {
                    $translations->where('locale', $validated['locale']);
                }
                if (isset($validated['status'])) {
                    $translations->where('status', $validated['status']);
                }
            });
        }

        $pages = $query->paginate($validated['per_page'] ?? 15);

        return response()->json([
            'data' => $pages->getCollection()->map(fn (Content $page) => $this->pageData($page)),
            'meta' => [
                'current_page' => $pages->currentPage(),
                'last_page' => $pages->lastPage(),
                'per_page' => $pages->perPage(),
                'total' => $pages->total(),
            ],
        ]);
    }

    public function store(Request $request, ContentPublicationService $publication): JsonResponse
    {
        $data = $request->validate([
            'locale' => ['required', 'string', 'max:12'],
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', Rule::unique('content_translations')->where('locale', $request->input('locale'))],
            'excerpt' => ['nullable', 'string'],
            'body' => ['nullable', 'string'],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string'],
            'featured_image_id' => ['nullable', 'integer', Rule::exists('media', 'id')->where(fn ($query) => $query->where('mime_type', 'like', 'image/%'))],
            'status' => ['sometimes', Rule::in(['draft', 'published'])],
        ]);

        $page = DB::transaction(function () use ($data, $request, $publication): Content {
            $page = Content::query()->create([
                'type' => 'page',
                'author_id' => $request->user()->getKey(),
            ]);

            $translation = $page->translations()->create([
                'locale' => $data['locale'],
                'title' => $data['title'],
                'slug' => $data['slug'],
                'excerpt' => $data['excerpt'] ?? null,
                'body' => $data['body'] ?? null,
                'seo_title' => $data['seo_title'] ?? null,
                'seo_description' => $data['seo_description'] ?? null,
                'status' => 'draft',
            ]);

            $this->setFeaturedImage($page, $data['featured_image_id'] ?? null);

            if (($data['status'] ?? 'draft') === 'published') {
                $publication->publish($translation, $request->user());
            }

            return $page->load(['translations', 'media']);
        });

        return response()->json(['data' => $this->pageData($page)], 201);
    }

    public function show(int $id): JsonResponse
    {
        $page = Content::query()
            ->where('type', 'page')
            ->with(['translations', 'media'])
            ->findOrFail($id);

        return response()->json(['data' => $this->pageData($page)]);
    }

    public function update(Request $request, int $id, ContentPublicationService $publication): JsonResponse
    {
        $page = Content::query()->where('type', 'page')->with('translations')->findOrFail($id);

        $existingTranslation = $page->translations->firstWhere('locale', $request->input('locale'));
        $slugRule = Rule::unique('content_translations')->where('locale', $request->input('locale'));
        if ($existingTranslation) {
            $slugRule->ignore($existingTranslation->getKey());
        }

        $data = $request->validate([
            'locale' => ['required', 'string', 'max:12'],
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'slug' => ['sometimes', 'required', 'string', 'max:255', $slugRule],
            'excerpt' => ['sometimes', 'nullable', 'string'],
            'body' => ['sometimes', 'nullable', 'string'],
            'seo_title' => ['sometimes', 'nullable', 'string', 'max:255'],
            'seo_description' => ['sometimes', 'nullable', 'string'],
            'featured_image_id' => ['sometimes', 'nullable', 'integer', Rule::exists('media', 'id')->where(fn ($query) => $query->where('mime_type', 'like', 'image/%'))],
            'status' => ['sometimes', Rule::in(['draft', 'published'])],
        ]);

        $page = DB::transaction(function () use ($page, $data, $request, $publication): Content {
            $translation = $page->translations()->where('locale', $data['locale'])->first();

            if (! $translation) {
                abort_unless(isset($data['title'], $data['slug']), 422, 'Title and slug are required to create a translation.');
                $translation = $page->translations()->create([
                    'locale' => $data['locale'],
                    'title' => $data['title'],
                    'slug' => $data['slug'],
                    'excerpt' => $data['excerpt'] ?? null,
                    'body' => $data['body'] ?? null,
                    'seo_title' => $data['seo_title'] ?? null,
                    'seo_description' => $data['seo_description'] ?? null,
                    'status' => 'draft',
                ]);
            } else {
                $translation->fill(collect($data)->only([
                    'title', 'slug', 'excerpt', 'body', 'seo_title', 'seo_description',
                ])->all())->save();
            }

            if (array_key_exists('featured_image_id', $data)) {
                $this->setFeaturedImage($page, $data['featured_image_id']);
            }

            if (($data['status'] ?? null) === 'published') {
                $publication->publish($translation->fresh(), $request->user());
            } elseif (($data['status'] ?? null) === 'draft') {
                $publication->unpublish($translation->fresh(), $request->user());
            }

            return $page->fresh()->load(['translations', 'media']);
        });

        return response()->json(['data' => $this->pageData($page)]);
    }

    public function destroy(int $id): JsonResponse
    {
        $page = Content::query()->where('type', 'page')->findOrFail($id);
        $page->delete();

        return response()->json([], 204);
    }

    private function setFeaturedImage(Content $page, ?int $mediaId): void
    {
        $page->media()->newPivotStatement()
            ->where('content_id', $page->getKey())
            ->where('role', 'featured_image')
            ->delete();

        if ($mediaId !== null) {
            $media = \\App\\Models\\Media::query()->lockForUpdate()->findOrFail($mediaId);
            abort_unless(str_starts_with((string) $media->mime_type, 'image/'), 422, 'Featured media must be an image.');
            $page->media()->attach($media->getKey(), ['role' => 'featured_image', 'position' => 0]);
        }
    }

    private function pageData(Content $page): array
    {
        $featuredImage = $page->media->first(fn ($media) => $media->pivot->role === 'featured_image');

        return [
            'id' => $page->getKey(),
            'author_id' => $page->author_id,
            'translations' => $page->translations->map(fn (ContentTranslation $translation) => [
                'id' => $translation->getKey(),
                'locale' => $translation->locale,
                'title' => $translation->title,
                'slug' => $translation->slug,
                'excerpt' => $translation->excerpt,
                'body' => $translation->body,
                'status' => $translation->status,
                'published_at' => $translation->published_at?->toISOString(),
                'seo_title' => $translation->seo_title,
                'seo_description' => $translation->seo_description,
            ])->values(),
            'featured_image' => $featuredImage ? [
                'id' => $featuredImage->getKey(),
                'url' => \\Illuminate\\Support\\Facades\\Storage::disk($featuredImage->disk)->url($featuredImage->path),
                'original_name' => $featuredImage->original_name,
                'mime_type' => $featuredImage->mime_type,
            ] : null,
            'created_at' => $page->created_at?->toISOString(),
            'updated_at' => $page->updated_at?->toISOString(),
        ];
    }
}
