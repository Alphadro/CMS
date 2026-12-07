<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Public;

use App\Models\Application;
use App\Models\Content;
use App\Models\ContentTranslation;
use App\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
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
        $query = Application::query()
            ->whereHas('content', fn ($q) => $q->where('type', 'application')->whereHas('translations', fn ($t) => $t->where('locale', $filters['locale'])->where('status', 'published')))
            ->with([
                'content.translations' => fn ($q) => $q->where('locale', $filters['locale'])->where('status', 'published'),
                'content.media',
                'translations' => fn ($q) => $q->where('locale', $filters['locale']),
                'downloads' => fn ($q) => $q->where('is_active', true)->orderBy('position'),
            ])->latest('updated_at');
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
                'translations' => fn ($q) => $q->where('locale', $locale),
                'downloads' => fn ($q) => $q->where('is_active', true)->orderBy('position'),
            ])->firstOrFail();
        return response()->json(['data' => $this->applicationData($application)]);
    }

    public function audioVideo(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'locale' => ['required', 'string', 'max:12'],
            'type' => ['sometimes', Rule::in(['audio', 'video'])],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        $query = Content::query()->whereIn('type', isset($filters['type']) ? [$filters['type']] : ['audio', 'video'])
            ->whereHas('translations', fn ($q) => $q->where('locale', $filters['locale'])->where('status', 'published'))
            ->with([
                'translations' => fn ($q) => $q->where('locale', $filters['locale'])->where('status', 'published'),
                'media',
                'categories' => fn ($q) => $q->where('is_active', true),
                'categories.translations' => fn ($q) => $q->where('locale', $filters['locale']),
            ])->orderBy('sort_order')->orderByDesc('updated_at');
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
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        $locale = $filters['locale'];
        $translation = $this->publishedTranslation('application', $slug, $locale);
        $application = Application::query()->where('content_id', $translation->content_id)->firstOrFail();
        $query = $application->linkedContent()->whereIn('contents.type', ['audio', 'video'])
            ->whereHas('translations', fn ($q) => $q->where('locale', $locale)->where('status', 'published'))
            ->with([
                'translations' => fn ($q) => $q->where('locale', $locale)->where('status', 'published'),
                'media',
                'categories' => fn ($q) => $q->where('is_active', true),
                'categories.translations' => fn ($q) => $q->where('locale', $locale),
            ])->orderBy('sort_order')->orderByDesc('contents.updated_at');
        $items = $query->paginate($filters['per_page'] ?? 15);
        return $this->paginated($items, fn (Content $content) => $this->contentData($content, true));
    }

    private function filters(Request $request): array
    {
        return $request->validate([
            'locale' => ['required', 'string', 'max:12'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]) + ['per_page' => 15];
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
        $data = [
            'id' => $content->getKey(), 'type' => $content->type,
            'title' => $translation?->title, 'slug' => $translation?->slug,
            'excerpt' => $translation?->excerpt, 'body' => $translation?->body,
            'published_at' => $translation?->published_at?->toISOString(),
            'seo_title' => $translation?->seo_title, 'seo_description' => $translation?->seo_description,
            'media' => $asset ? $this->mediaData($asset) : null,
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
        $details = $application->translations->first();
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
            'privacy_policy' => $details?->privacy_policy, 'technical_info' => $details?->technical_info,
            'icon' => $byRole('icon')->first(), 'screenshots' => $byRole('screenshot'),
            'prayer_pdfs' => $byRole('prayer_pdf'), 'audio' => $byRole('audio'),
            'downloads' => $application->downloads->map(fn ($download) => [
                'store' => $download->store, 'platform' => $download->platform,
                'label' => $download->label, 'url' => $download->url, 'position' => $download->position,
            ])->values(),
        ];
    }
}
