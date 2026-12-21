<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Public;

use App\Models\Application;
use App\Models\Category;
use App\Models\Content;
use App\Models\ContentTranslation;
use App\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

final class PublicContentController extends Controller
{
    public function pages(Request $request): JsonResponse
    {
        $filters = $this->filters($request);
        $query = Content::query()->where('type', 'page')
            ->whereHas('translations', fn ($q) => $q->where('locale', $filters['locale'])->where('status', 'published'))
            ->with(['translations' => fn ($q) => $q->where('locale', $filters['locale'])->where('status', 'published'), 'media']);
        return $this->paginated($query->orderByDesc('updated_at')->paginate($filters['per_page']), fn (Content $content) => $this->contentData($content));
    }

    public function page(string $slug, Request $request): JsonResponse
    {
        $locale = $this->locale($request);
        $translation = $this->publishedTranslation('page', $slug, $locale);
        $content = $translation->content()->with(['translations' => fn ($q) => $q->where('locale', $locale)->where('status', 'published'), 'media'])->firstOrFail();
        return response()->json(['data' => $this->contentData($content)]);
    }

    public function applications(Request $request): JsonResponse
    {
        $filters = $this->filters($request);
        $sort = $request->validate(['sort' => ['sometimes', Rule::in(['latest', 'oldest', 'popular', 'title'])]])['sort'] ?? 'latest';
        $query = Application::query()
            ->whereHas('content', fn ($q) => $q->where('type', 'application')->whereHas('translations', fn ($t) => $t->where('locale', $filters['locale'])->where('status', 'published')))
            ->when($filters['category'] ?? null, fn ($q, $slug) => $q->whereHas('content', fn ($c) => $this->inCategory($c, $slug, $filters['locale'])))
            ->with([
                'content.translations' => fn ($q) => $q->where('locale', $filters['locale'])->where('status', 'published'),
                'content.media',
                'content.categories' => fn ($q) => $q->where('is_active', true),
                'content.categories.translations' => fn ($q) => $q->where('locale', $filters['locale']),
                'translations' => fn ($q) => $q->where('locale', $filters['locale']),
                'translations.experiences' => fn ($q) => $q->where('is_active', true)->orderBy('position'),
                'translations.faqs' => fn ($q) => $q->where('is_active', true)->orderBy('position'),
                'translations.updates' => fn ($q) => $q->where('is_active', true)->orderBy('position'),
                'storeRatings',
                'downloads' => fn ($q) => $q->where('is_active', true)->orderBy('position'),
            ]);
        $this->orderApplications($query, $sort, $filters['locale']);
        return $this->paginated($query->paginate($filters['per_page']), fn (Application $application) => $this->applicationData($application));
    }

    public function application(string $slug, Request $request): JsonResponse
    {
        $locale = $this->locale($request);
        $translation = $this->publishedTranslation('application', $slug, $locale);
        $application = Application::query()->where('content_id', $translation->content_id)
            ->with([
                'content.translations' => fn ($q) => $q->where('locale', $locale)->where('status', 'published'),
                'content.media',
                'content.categories' => fn ($q) => $q->where('is_active', true),
                'content.categories.translations' => fn ($q) => $q->where('locale', $locale),
                'translations',
                'translations.experiences' => fn ($q) => $q->where('is_active', true)->orderBy('position'),
                'translations.faqs' => fn ($q) => $q->where('is_active', true)->orderBy('position'),
                'translations.updates' => fn ($q) => $q->where('is_active', true)->orderBy('position'),
                'storeRatings',
                'downloads' => fn ($q) => $q->where('is_active', true)->orderBy('position'),
            ])->firstOrFail();
        $data = $this->applicationData($application);
        $data['related_applications'] = $this->relatedApplications($application, $locale);
        return response()->json(['data' => $data]);
    }

    public function submitApplicationReport(string $slug, Request $request): JsonResponse
    {
        $data = $request->validate([
            'locale' => ['required', 'string', 'max:12'],
            'type' => ['required', Rule::in(['error', 'suggestion'])],
            'name' => ['sometimes', 'nullable', 'string', 'max:120'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ]);

        $translation = $this->publishedTranslation('application', $slug, $data['locale']);
        $application = Application::query()->where('content_id', $translation->content_id)->firstOrFail();
        $report = $application->reports()->create([
            'locale' => $data['locale'],
            'type' => $data['type'],
            'name' => $data['name'] ?? null,
            'email' => $data['email'] ?? null,
            'message' => $data['message'],
            'status' => 'pending',
        ]);

        return response()->json([
            'data' => ['id' => $report->getKey(), 'status' => 'received'],
            'message' => 'گزارش شما ثبت شد. از اطلاع‌رسانی شما سپاسگزاریم.',
        ], 201);
    }

    public function audioVideo(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'locale' => ['required', 'string', 'max:12'],
            'type' => ['sometimes', Rule::in(['audio', 'video'])],
            'category' => ['sometimes', 'string', 'max:160'],
            'sort' => ['sometimes', Rule::in(['manual', 'latest', 'oldest', 'title'])],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        $query = Content::query()->whereIn('type', isset($filters['type']) ? [$filters['type']] : ['audio', 'video'])
            ->whereHas('translations', fn ($q) => $q->where('locale', $filters['locale'])->where('status', 'published'))
            ->when($filters['category'] ?? null, fn ($q, $slug) => $this->inCategory($q, $slug, $filters['locale']))
            ->with([
                'translations' => fn ($q) => $q->where('locale', $filters['locale'])->where('status', 'published'),
                'media',
                'categories' => fn ($q) => $q->where('is_active', true),
                'categories.translations' => fn ($q) => $q->where('locale', $filters['locale']),
            ]);
        $this->orderContents($query, $filters['sort'] ?? 'manual', $filters['locale']);
        return $this->paginated($query->paginate($filters['per_page'] ?? 15), fn (Content $content) => $this->contentData($content, true));
    }

    public function audioVideoItem(string $slug, Request $request): JsonResponse
    {
        $locale = $this->locale($request);
        $translation = ContentTranslation::query()->where('slug', $slug)->where('locale', $locale)
            ->where('status', 'published')->whereHas('content', fn ($q) => $q->whereIn('type', ['audio', 'video']))->firstOrFail();
        $content = $translation->content()->with([
            'translations' => fn ($q) => $q->where('locale', $locale)->where('status', 'published'),
            'media',
            'categories' => fn ($q) => $q->where('is_active', true),
            'categories.translations' => fn ($q) => $q->where('locale', $locale),
        ])->firstOrFail();
        return response()->json(['data' => $this->contentData($content, true)]);
    }

    public function applicationContent(string $slug, Request $request): JsonResponse
    {
        $filters = $request->validate([
            'locale' => ['required', 'string', 'max:12'],
            'type' => ['sometimes', Rule::in(['audio', 'video'])],
            'category' => ['sometimes', 'string', 'max:160'],
            'sort' => ['sometimes', Rule::in(['manual', 'latest', 'oldest', 'title'])],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        $locale = $filters['locale'];
        $translation = $this->publishedTranslation('application', $slug, $locale);
        $application = Application::query()->where('content_id', $translation->content_id)->firstOrFail();
        $query = $application->linkedContent()
            ->whereIn('contents.type', isset($filters['type']) ? [$filters['type']] : ['audio', 'video'])
            ->when($filters['category'] ?? null, fn ($q, $categorySlug) => $this->inCategory($q, $categorySlug, $locale))
            ->whereHas('translations', fn ($q) => $q->where('locale', $locale)->where('status', 'published'))
            ->with([
                'translations' => fn ($q) => $q->where('locale', $locale)->where('status', 'published'),
                'media',
                'categories' => fn ($q) => $q->where('is_active', true),
                'categories.translations' => fn ($q) => $q->where('locale', $locale),
            ]);
        $this->orderContents($query, $filters['sort'] ?? 'manual', $locale);
        $items = $query->paginate($filters['per_page'] ?? 15);
        return $this->paginated($items, fn (Content $content) => $this->contentData($content, true));
    }

    /** Called by the public site when an application page is opened; counts one view. */
    public function recordView(string $slug, Request $request): JsonResponse
    {
        $locale = $this->locale($request);
        $translation = $this->publishedTranslation('application', $slug, $locale);

        // Query builder on purpose: a view must not touch updated_at.
        DB::table('applications')->where('content_id', $translation->content_id)->increment('view_count');

        return response()->json(['data' => [
            'view_count' => (int) DB::table('applications')->where('content_id', $translation->content_id)->value('view_count'),
        ]]);
    }

    /** A column of the published translation in the locale, usable as an ORDER BY subquery. */
    private function translationColumn(string $column, string $locale, string $contentIdColumn)
    {
        return ContentTranslation::query()->select($column)
            ->whereColumn('content_translations.content_id', $contentIdColumn)
            ->where('locale', $locale)->where('status', 'published')->limit(1);
    }

    private function orderApplications($query, string $sort, string $locale): void
    {
        $column = fn (string $name) => $this->translationColumn($name, $locale, 'applications.content_id');

        match ($sort) {
            'oldest' => $query->orderBy($column('published_at'))->orderBy('applications.id'),
            'popular' => $query->orderByDesc('applications.view_count')->orderByDesc('applications.id'),
            'title' => $query->orderBy($column('title'))->orderBy('applications.id'),
            default => $query->orderByDesc($column('published_at'))->orderByDesc('applications.id'),
        };
    }

    private function orderContents($query, string $sort, string $locale): void
    {
        $column = fn (string $name) => $this->translationColumn($name, $locale, 'contents.id');

        match ($sort) {
            'latest' => $query->orderByDesc($column('published_at'))->orderByDesc('contents.id'),
            'oldest' => $query->orderBy($column('published_at'))->orderBy('contents.id'),
            'title' => $query->orderBy($column('title'))->orderBy('contents.id'),
            default => $query->orderBy('contents.sort_order')->orderByDesc('contents.updated_at')->orderByDesc('contents.id'),
        };
    }

    private function filters(Request $request): array
    {
        return $request->validate([
            'locale' => ['required', 'string', 'max:12'],
            'category' => ['sometimes', 'string', 'max:160'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]) + ['per_page' => 15];
    }

    /** Restricts a content query to active categories identified by their slug in the given locale. */
    private function inCategory($query, string $slug, string $locale)
    {
        return $query->whereHas('categories', fn ($q) => $q->where('is_active', true)
            ->whereHas('translations', fn ($t) => $t->where('locale', $locale)->where('slug', $slug)));
    }

    private function categoryData(Category $category, string $locale): array
    {
        $translation = $category->translations->firstWhere('locale', $locale);

        return [
            'id' => $category->getKey(),
            'parent_id' => $category->parent_id,
            'scope' => $category->scope,
            'position' => $category->position,
            'name' => $translation?->name,
            'slug' => $translation?->slug,
            'description' => $translation?->description,
        ];
    }

    public function categories(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'locale' => ['required', 'string', 'max:12'],
            'scope' => ['sometimes', 'string', 'max:32'],
        ]);

        $categories = Category::query()
            ->where('is_active', true)
            ->when($filters['scope'] ?? null, fn ($q, $scope) => $q->where('scope', $scope))
            ->whereHas('translations', fn ($q) => $q->where('locale', $filters['locale']))
            ->with(['translations' => fn ($q) => $q->where('locale', $filters['locale'])])
            ->orderBy('position')->orderBy('id')
            ->get();

        return response()->json([
            'data' => $categories->map(fn (Category $category) => $this->categoryData($category, $filters['locale']))->values(),
        ]);
    }

    /** Other published applications for the "more apps" block of an application page. */
    private function relatedApplications(Application $current, string $locale): array
    {
        return Application::query()
            ->where('id', '!=', $current->getKey())
            ->whereHas('content', fn ($q) => $q->where('type', 'application')
                ->whereHas('translations', fn ($t) => $t->where('locale', $locale)->where('status', 'published')))
            ->with([
                'content.translations' => fn ($q) => $q->where('locale', $locale)->where('status', 'published'),
                'content.media',
            ])
            ->latest('updated_at')->limit(6)->get()
            ->map(function (Application $application): array {
                $translation = $application->content->translations->first();
                $icon = $application->content->media->first(fn (Media $media) => $media->pivot->role === 'icon');

                return [
                    'id' => $application->getKey(),
                    'slug' => $translation?->slug,
                    'title' => $translation?->title,
                    'excerpt' => $translation?->excerpt,
                    'icon' => $icon ? $this->mediaData($icon) : null,
                ];
            })->values()->all();
    }

    private function locale(Request $request): string
    {
        return $request->validate(['locale' => ['required', 'string', 'max:12']])['locale'];
    }

    private function publishedTranslation(string $type, string $slug, string $locale): ContentTranslation
    {
        return ContentTranslation::query()->where('slug', $slug)->where('locale', $locale)->where('status', 'published')
            ->whereHas('content', fn ($q) => $q->where('type', $type))->firstOrFail();
    }

    private function paginated($paginator, callable $map): JsonResponse
    {
        return response()->json([
            'data' => $paginator->getCollection()->map($map)->values(),
            'meta' => [
                'current_page' => $paginator->currentPage(), 'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(), 'total' => $paginator->total(),
            ],
        ]);
    }

    private function contentData(Content $content, bool $includeRelations = false): array
    {
        $translation = $content->translations->first();
        $assetRole = match ($content->type) {
            'audio' => 'audio_asset',
            'video' => 'video_asset',
            default => 'featured_image',
        };
        $asset = $content->media->first(fn (Media $media) => $media->pivot->role === $assetRole);
        $cover = $content->media->first(fn (Media $media) => $media->pivot->role === 'featured_image');
        $data = [
            'id' => $content->getKey(), 'type' => $content->type,
            'title' => $translation?->title, 'slug' => $translation?->slug,
            'excerpt' => $translation?->excerpt, 'body' => $translation?->body,
            'published_at' => $translation?->published_at?->toISOString(),
            'seo_title' => $translation?->seo_title, 'seo_description' => $translation?->seo_description,
            'media' => $asset ? $this->mediaData($asset) : null,
            'cover_image' => $cover ? $this->mediaData($cover) : null,
        ];
        if ($includeRelations) {
            $data['categories'] = $content->categories->map(fn ($category) => [
                'id' => $category->getKey(),
                'name' => $category->translations->firstWhere('locale', $translation?->locale)?->name,
                'slug' => $category->translations->firstWhere('locale', $translation?->locale)?->slug,
            ])->values();
        }
        return $data;
    }

    private function mediaData(Media $media): array
    {
        return [
            'id' => $media->getKey(), 'original_name' => $media->original_name,
            'mime_type' => $media->mime_type, 'size' => $media->size,
            'url' => Storage::disk($media->disk)->url($media->path),
        ];
    }

    private function applicationData(Application $application): array
    {
        $translation = $application->content->translations->first();
        $locale = $translation?->locale;
        $details = $application->translations->firstWhere('locale', $locale)
            ?? $application->translations->first();
        $byRole = fn (string $role) => $application->content->media
            ->filter(fn (Media $media) => $media->pivot->role === $role)
            ->map(fn (Media $media) => $this->mediaData($media))
            ->values();
        return [
            'id' => $application->getKey(), 'title' => $translation?->title, 'slug' => $translation?->slug,
            'excerpt' => $translation?->excerpt, 'body' => $translation?->body,
            'published_at' => $translation?->published_at?->toISOString(),
            'developer_name' => $application->developer_name, 'version' => $application->version,
            'package_identifier' => $application->package_identifier, 'platforms' => $application->platforms,
            'view_count' => $application->view_count, 'installation_count' => $application->installation_count,
            'total_votes' => $application->total_votes, 'average_rating' => $application->average_rating,
            'description' => $details?->description, 'prayer_text' => $details?->prayer_text,
            'prayer_translations' => $application->translations
                ->filter(fn ($row) => filled($row->prayer_text))
                ->sortBy(fn ($row) => match ($row->locale) {
                    'fa' => 0,
                    'ur' => 1,
                    'en' => 2,
                    default => 9,
                })
                ->map(fn ($row) => [
                    'locale' => $row->locale,
                    'text' => $row->prayer_text,
                ])->values(),
            'privacy_policy' => $details?->privacy_policy, 'technical_info' => $details?->technical_info,
            'store_ratings' => $application->storeRatings->map(fn ($rating) => [
                'store' => $rating->store, 'rating' => $rating->rating,
                'total_votes' => $rating->total_votes, 'source_url' => $rating->source_url,
            ])->values(),
            'experiences' => $details?->experiences->map(fn ($item) => [
                'display_name' => $item->display_name, 'source_store' => $item->source_store,
                'rating' => $item->rating, 'body' => $item->body,
            ])->values() ?? [],
            'faqs' => $details?->faqs->map(fn ($item) => [
                'question' => $item->question, 'answer' => $item->answer,
            ])->values() ?? [],
            'updates' => $details?->updates->map(fn ($item) => [
                'version' => $item->version, 'platform' => $item->platform, 'title' => $item->title,
                'body' => $item->body, 'released_at' => $item->released_at?->toDateString(),
            ])->values() ?? [],
            'categories' => $application->content->categories
                ->map(fn (Category $category) => $this->categoryData($category, $translation?->locale ?? ''))->values(),
            'icon' => $byRole('icon')->first(), 'screenshots' => $byRole('screenshot'),
            'prayer_pdfs' => $byRole('prayer_pdf'), 'audio' => $byRole('audio'),
            'downloads' => $application->downloads->map(fn ($download) => [
                'store' => $download->store, 'platform' => $download->platform,
                'label' => $download->label, 'url' => $download->url, 'position' => $download->position,
            ])->values(),
        ];
    }
}
