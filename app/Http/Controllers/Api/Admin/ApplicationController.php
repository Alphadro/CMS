<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Application\Categories\CategoryService;
use App\Application\Content\ContentPublicationService;
use App\Models\Application;
use App\Models\ApplicationTranslation;
use App\Models\Content;
use App\Models\ContentTranslation;
use App\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class ApplicationController extends Controller
{
    /** Media roles owned by the application profile (other roles on the content are left untouched). */
    private const MEDIA_ROLES = ['icon', 'screenshot', 'prayer_pdf', 'audio'];

    private const RELATIONS = ['content.translations', 'content.media', 'content.categories', 'translations.experiences', 'translations.faqs', 'translations.updates', 'downloads', 'storeRatings'];

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'locale' => ['sometimes', 'string', 'max:12'],
            'status' => ['sometimes', Rule::in(['draft', 'published'])],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Application::query()
            ->whereHas('content', fn ($content) => $content->where('type', 'application'))
            ->with(self::RELATIONS)
            ->latest();

        if (isset($filters['locale']) || isset($filters['status'])) {
            $query->whereHas('content.translations', function ($translations) use ($filters): void {
                if (isset($filters['locale'])) {
                    $translations->where('locale', $filters['locale']);
                }
                if (isset($filters['status'])) {
                    $translations->where('status', $filters['status']);
                }
            });
        }

        $applications = $query->paginate($filters['per_page'] ?? 15);

        return response()->json([
            'data' => $applications->getCollection()->map(fn (Application $application) => $this->applicationData($application)),
            'meta' => [
                'current_page' => $applications->currentPage(),
                'last_page' => $applications->lastPage(),
                'per_page' => $applications->perPage(),
                'total' => $applications->total(),
            ],
        ]);
    }

    public function store(Request $request, ContentPublicationService $publication, CategoryService $categoryService): JsonResponse
    {
        $data = $this->validatedData($request, true);

        $application = DB::transaction(function () use ($data, $request, $publication, $categoryService): Application {
            $content = Content::query()->create([
                'type' => 'application',
                'author_id' => $request->user()->getKey(),
            ]);

            $contentTranslation = $content->translations()->create([
                'locale' => $data['locale'],
                'title' => $data['title'],
                'slug' => $data['slug'],
                'excerpt' => $data['excerpt'] ?? null,
                'body' => $data['body'] ?? null,
                'seo_title' => $data['seo_title'] ?? null,
                'seo_description' => $data['seo_description'] ?? null,
                'status' => 'draft',
            ]);

            $application = $content->application()->create($this->applicationAttributes($data));
            $applicationTranslation = $application->translations()->create($this->translationAttributes($data, $application->getKey()));
            $this->replaceDownloads($application, $data['downloads'] ?? []);
            $this->replaceStoreRatings($application, $data['store_ratings'] ?? []);
            $this->replaceTranslationDetails($applicationTranslation, $data);
            if (array_key_exists('media', $data)) {
                $this->replaceMedia($application, $data['media']);
            }

            if (array_key_exists('category_ids', $data)) {
                $categoryService->syncContentCategories($application->content, $data['category_ids']);
            }

            if (($data['status'] ?? 'draft') === 'published') {
                $publication->publish($contentTranslation, $request->user());
            }

            return $application->load(self::RELATIONS);
        });

        return response()->json(['data' => $this->applicationData($application)], 201);
    }

    public function show(int $id): JsonResponse
    {
        $application = Application::query()
            ->whereHas('content', fn ($content) => $content->where('type', 'application'))
            ->with(self::RELATIONS)
            ->findOrFail($id);

        return response()->json(['data' => $this->applicationData($application)]);
    }

    public function update(Request $request, int $id, ContentPublicationService $publication, CategoryService $categoryService): JsonResponse
    {
        $application = Application::query()
            ->whereHas('content', fn ($content) => $content->where('type', 'application'))
            ->with(self::RELATIONS)
            ->findOrFail($id);

        $data = $this->validatedData($request, false, $application);

        $application = DB::transaction(function () use ($application, $data, $request, $publication, $categoryService): Application {
            $content = $application->content;
            $contentTranslation = $content->translations()->where('locale', $data['locale'])->first();

            if (! $contentTranslation) {
                abort_unless(isset($data['title'], $data['slug']), 422, 'Title and slug are required to create a translation.');
                $contentTranslation = $content->translations()->create([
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
                $contentTranslation->fill(collect($data)->only([
                    'title', 'slug', 'excerpt', 'body', 'seo_title', 'seo_description',
                ])->all())->save();
            }

            $application->fill($this->applicationAttributes($data))->save();

            $applicationTranslation = $application->translations()->where('locale', $data['locale'])->first();
            $translationAttributes = $this->translationAttributes($data, $application->getKey());
            if ($applicationTranslation) {
                $applicationTranslation->fill(collect($data)->only([
                    'description', 'prayer_text', 'privacy_policy', 'technical_info',
                ])->all())->save();
            } else {
                $applicationTranslation = $application->translations()->create($translationAttributes);
            }

            if (array_key_exists('store_ratings', $data)) {
                $this->replaceStoreRatings($application, $data['store_ratings']);
            }
            $this->replaceTranslationDetails($applicationTranslation, $data);

            if (array_key_exists('downloads', $data)) {
                $this->replaceDownloads($application, $data['downloads']);
            }

            if (array_key_exists('media', $data)) {
                $this->replaceMedia($application, $data['media']);
            }

            if (array_key_exists('category_ids', $data)) {
                $categoryService->syncContentCategories($application->content, $data['category_ids']);
            }

            if (($data['status'] ?? null) === 'published') {
                $publication->publish($contentTranslation->fresh(), $request->user());
            } elseif (($data['status'] ?? null) === 'draft') {
                $publication->unpublish($contentTranslation->fresh(), $request->user());
            }

            return $application->fresh()->load(self::RELATIONS);
        });

        return response()->json(['data' => $this->applicationData($application)]);
    }

    public function destroy(int $id): JsonResponse
    {
        $application = Application::query()
            ->whereHas('content', fn ($content) => $content->where('type', 'application'))
            ->findOrFail($id);

        $application->content()->delete();

        return response()->json([], 204);
    }

    private function validatedData(Request $request, bool $creating, ?Application $application = null): array
    {
        $locale = $request->input('locale');
        $existingTranslation = $application?->content?->translations?->firstWhere('locale', $locale);
        $slugRule = Rule::unique('content_translations')->where('locale', $locale);
        if ($existingTranslation) {
            $slugRule->ignore($existingTranslation->getKey());
        }

        $rules = [
            'locale' => ['required', 'string', 'max:12'],
            'title' => [$creating ? 'required' : 'sometimes', 'string', 'max:255'],
            'slug' => [$creating ? 'required' : 'sometimes', 'string', 'max:255', $slugRule],
            'excerpt' => ['sometimes', 'nullable', 'string'],
            'body' => ['sometimes', 'nullable', 'string'],
            'seo_title' => ['sometimes', 'nullable', 'string', 'max:255'],
            'seo_description' => ['sometimes', 'nullable', 'string'],
            'developer_name' => ['sometimes', 'nullable', 'string', 'max:160'],
            'version' => ['sometimes', 'nullable', 'string', 'max:80'],
            'package_identifier' => ['sometimes', 'nullable', 'string', 'max:255'],
            'platforms' => ['sometimes', 'nullable', 'array'],
            'platforms.*' => ['string', 'max:32'],
            'view_count' => ['sometimes', 'integer', 'min:0'],
            'installation_count' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'total_votes' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'average_rating' => ['sometimes', 'nullable', 'numeric', 'between:0,5'],
            'description' => ['sometimes', 'nullable', 'string'],
            'prayer_text' => ['sometimes', 'nullable', 'string'],
            'prayer_translations' => ['sometimes', 'array:fa,ur,en'],
            'prayer_translations.*' => ['nullable', 'string', 'max:100000'],
            'privacy_policy' => ['sometimes', 'nullable', 'string'],
            'technical_info' => ['sometimes', 'nullable', 'array'],
            'store_ratings' => ['sometimes', 'array', 'max:20'],
            'store_ratings.*.store' => ['required_with:store_ratings', Rule::in(['google_play', 'app_store', 'cafe_bazaar', 'direct', 'official', 'other']), 'distinct'],
            'store_ratings.*.rating' => ['required_with:store_ratings', 'numeric', 'between:0,5'],
            'store_ratings.*.total_votes' => ['nullable', 'integer', 'min:0'],
            'store_ratings.*.source_url' => ['nullable', 'string', 'max:2048'],
            'store_ratings.*.position' => ['sometimes', 'integer', 'min:0'],
            'experiences' => ['sometimes', 'array', 'max:100'],
            'experiences.*.display_name' => ['required_with:experiences', 'string', 'max:120'],
            'experiences.*.source_store' => ['nullable', Rule::in(['google_play', 'app_store', 'cafe_bazaar', 'direct', 'official', 'other'])],
            'experiences.*.rating' => ['nullable', 'numeric', 'between:0,5'],
            'experiences.*.body' => ['required_with:experiences', 'string', 'max:5000'],
            'experiences.*.is_active' => ['sometimes', 'boolean'],
            'experiences.*.position' => ['sometimes', 'integer', 'min:0'],
            'faqs' => ['sometimes', 'array', 'max:50'],
            'faqs.*.question' => ['required_with:faqs', 'string', 'max:255'],
            'faqs.*.answer' => ['required_with:faqs', 'string', 'max:10000'],
            'faqs.*.is_active' => ['sometimes', 'boolean'],
            'faqs.*.position' => ['sometimes', 'integer', 'min:0'],
            'updates' => ['sometimes', 'array', 'max:50'],
            'updates.*.version' => ['required_with:updates', 'string', 'max:80'],
            'updates.*.platform' => ['nullable', 'string', 'max:32'],
            'updates.*.title' => ['required_with:updates', 'string', 'max:255'],
            'updates.*.body' => ['required_with:updates', 'string', 'max:10000'],
            'updates.*.released_at' => ['nullable', 'date'],
            'updates.*.is_active' => ['sometimes', 'boolean'],
            'updates.*.position' => ['sometimes', 'integer', 'min:0'],
            'status' => ['sometimes', Rule::in(['draft', 'published'])],
            'downloads' => ['sometimes', 'array'],
            'downloads.*.store' => ['required_with:downloads', 'string', 'max:32'],
            'downloads.*.platform' => ['nullable', 'string', 'max:32'],
            'downloads.*.label' => ['nullable', 'string', 'max:120'],
            'downloads.*.url' => ['required_with:downloads', 'string', 'max:2048'],
            'downloads.*.position' => ['sometimes', 'integer', 'min:0'],
            'downloads.*.is_active' => ['sometimes', 'boolean'],
            'category_ids' => ['sometimes', 'array'],
            'category_ids.*' => ['integer', 'distinct', 'exists:categories,id'],
            'media' => ['sometimes', 'array', 'max:60'],
            'media.*.media_id' => ['required', 'integer', 'exists:media,id'],
            'media.*.role' => ['required', Rule::in(self::MEDIA_ROLES)],
            'media.*.position' => ['sometimes', 'integer', 'min:0'],
        ];

        $data = $request->validate($rules);

        foreach ($data['downloads'] ?? [] as $index => $download) {
            if (! $this->isValidDownloadUrl($download['store'], $download['url'])) {
                throw ValidationException::withMessages([
                    "downloads.{$index}.url" => ['External store links must use HTTPS. Direct downloads may also use a safe site-relative path.'],
                ]);
            }
        }
        foreach ($data['store_ratings'] ?? [] as $index => $rating) {
            if (! empty($rating['source_url']) && ! $this->isValidDownloadUrl('external', $rating['source_url'])) {
                throw ValidationException::withMessages([
                    "store_ratings.{$index}.source_url" => ['Rating source links must use HTTPS.'],
                ]);
            }
        }

        if (array_key_exists('media', $data)) {
            $this->assertMediaMatchesRoles($data['media']);
        }

        return $data;
    }

    private function isValidDownloadUrl(string $store, string $url): bool
    {
        if (preg_match('/[\\x00-\\x1F\\x7F]/', $url) === 1 || str_contains($url, '\\')) {
            return false;
        }

        if ($store === 'direct' && str_starts_with($url, '/') && ! str_starts_with($url, '//')) {
            return true;
        }

        $parts = parse_url($url);

        return is_array($parts)
            && strtolower((string) ($parts['scheme'] ?? '')) === 'https'
            && ! empty($parts['host']);
    }

    private function applicationAttributes(array $data): array
    {
        return collect($data)->only([
            'developer_name', 'version', 'package_identifier', 'platforms',
            'view_count', 'installation_count', 'total_votes', 'average_rating', 'prayer_translations',
        ])->all();
    }

    private function translationAttributes(array $data, int $applicationId): array
    {
        return [
            'application_id' => $applicationId,
            'locale' => $data['locale'],
            'description' => $data['description'] ?? null,
            'prayer_text' => $data['prayer_text'] ?? null,
            'privacy_policy' => $data['privacy_policy'] ?? null,
            'technical_info' => $data['technical_info'] ?? null,
        ];
    }

    private function replaceStoreRatings(Application $application, array $ratings): void
    {
        $application->storeRatings()->delete();
        foreach (array_values($ratings) as $index => $rating) {
            $application->storeRatings()->create([
                'store' => $rating['store'],
                'rating' => $rating['rating'],
                'total_votes' => $rating['total_votes'] ?? null,
                'source_url' => $rating['source_url'] ?? null,
                'position' => $rating['position'] ?? $index,
            ]);
        }
    }

    private function replaceTranslationDetails(ApplicationTranslation $translation, array $data): void
    {
        if (array_key_exists('experiences', $data)) {
            $translation->experiences()->delete();
            foreach (array_values($data['experiences']) as $index => $experience) {
                $translation->experiences()->create([
                    'display_name' => $experience['display_name'],
                    'source_store' => $experience['source_store'] ?? null,
                    'rating' => $experience['rating'] ?? null,
                    'body' => $experience['body'],
                    'is_active' => $experience['is_active'] ?? true,
                    'position' => $experience['position'] ?? $index,
                ]);
            }
        }

        if (array_key_exists('faqs', $data)) {
            $translation->faqs()->delete();
            foreach (array_values($data['faqs']) as $index => $faq) {
                $translation->faqs()->create([
                    'question' => $faq['question'],
                    'answer' => $faq['answer'],
                    'is_active' => $faq['is_active'] ?? true,
                    'position' => $faq['position'] ?? $index,
                ]);
            }
        }

        if (array_key_exists('updates', $data)) {
            $translation->updates()->delete();
            foreach (array_values($data['updates']) as $index => $update) {
                $translation->updates()->create([
                    'version' => $update['version'],
                    'platform' => $update['platform'] ?? null,
                    'title' => $update['title'],
                    'body' => $update['body'],
                    'released_at' => $update['released_at'] ?? null,
                    'is_active' => $update['is_active'] ?? true,
                    'position' => $update['position'] ?? $index,
                ]);
            }
        }
    }

    private function replaceDownloads(Application $application, array $downloads): void
    {
        $application->downloads()->delete();

        foreach ($downloads as $download) {
            $application->downloads()->create([
                'store' => $download['store'],
                'platform' => $download['platform'] ?? null,
                'label' => $download['label'] ?? null,
                'url' => $download['url'],
                'position' => $download['position'] ?? 0,
                'is_active' => $download['is_active'] ?? true,
            ]);
        }
    }

    private function replaceMedia(Application $application, array $items): void
    {
        DB::table('content_media')
            ->where('content_id', $application->content_id)
            ->whereIn('role', self::MEDIA_ROLES)
            ->delete();

        foreach (array_values($items) as $index => $item) {
            DB::table('content_media')->insert([
                'content_id' => $application->content_id,
                'media_id' => $item['media_id'],
                'role' => $item['role'],
                'position' => $item['position'] ?? $index,
            ]);
        }
    }

    /**
     * The media type must match its role, an application has at most one icon,
     * and the same file cannot be attached twice with the same role.
     */
    private function assertMediaMatchesRoles(array $items): void
    {
        $files = Media::query()->whereIn('id', collect($items)->pluck('media_id'))->get()->keyBy('id');
        $errors = [];
        $seen = [];
        $icons = 0;

        foreach (array_values($items) as $index => $item) {
            $pair = $item['media_id'].':'.$item['role'];
            if (isset($seen[$pair])) {
                $errors["media.$index.media_id"] = ['This file is already attached with the same role.'];
            }
            $seen[$pair] = true;

            if ($item['role'] === 'icon') {
                $icons++;
            }

            $mime = (string) ($files[$item['media_id']]->mime_type ?? '');
            $matches = match ($item['role']) {
                'icon', 'screenshot' => str_starts_with($mime, 'image/'),
                'prayer_pdf' => $mime === 'application/pdf',
                'audio' => str_starts_with($mime, 'audio/'),
                default => false,
            };
            if (! $matches) {
                $errors["media.$index.role"] = ["A {$mime} file cannot be used as {$item['role']}."];
            }
        }

        if ($icons > 1) {
            $errors['media'] = ['An application can have only one icon.'];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function applicationData(Application $application): array
    {
        return [
            'id' => $application->getKey(),
            'content_id' => $application->content_id,
            'author_id' => $application->content?->author_id,
            'translations' => $application->content?->translations?->map(fn (ContentTranslation $translation) => [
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
            ])->values() ?? [],
            'application_translations' => $application->translations->map(fn ($translation) => [
                'id' => $translation->getKey(),
                'locale' => $translation->locale,
                'description' => $translation->description,
                'prayer_text' => $translation->prayer_text,
                'privacy_policy' => $translation->privacy_policy,
                'technical_info' => $translation->technical_info,
                'experiences' => $translation->experiences->map(fn ($item) => [
                    'id' => $item->getKey(), 'display_name' => $item->display_name,
                    'source_store' => $item->source_store, 'rating' => $item->rating,
                    'body' => $item->body, 'is_active' => $item->is_active, 'position' => $item->position,
                ])->values(),
                'faqs' => $translation->faqs->map(fn ($item) => [
                    'id' => $item->getKey(), 'question' => $item->question,
                    'answer' => $item->answer, 'is_active' => $item->is_active, 'position' => $item->position,
                ])->values(),
                'updates' => $translation->updates->map(fn ($item) => [
                    'id' => $item->getKey(), 'version' => $item->version, 'platform' => $item->platform,
                    'title' => $item->title, 'body' => $item->body,
                    'released_at' => $item->released_at?->toDateString(),
                    'is_active' => $item->is_active, 'position' => $item->position,
                ])->values(),
            ])->values(),
            'store_ratings' => $application->storeRatings->map(fn ($item) => [
                'id' => $item->getKey(), 'store' => $item->store, 'rating' => $item->rating,
                'total_votes' => $item->total_votes, 'source_url' => $item->source_url, 'position' => $item->position,
            ])->values(),
            'developer_name' => $application->developer_name,
            'version' => $application->version,
            'package_identifier' => $application->package_identifier,
            'platforms' => $application->platforms,
            'view_count' => $application->view_count,
            'installation_count' => $application->installation_count,
            'total_votes' => $application->total_votes,
            'average_rating' => $application->average_rating,
            'prayer_translations' => $application->prayer_translations,
            'downloads' => $application->downloads->map(fn ($download) => [
                'id' => $download->getKey(),
                'store' => $download->store,
                'platform' => $download->platform,
                'label' => $download->label,
                'url' => $download->url,
                'position' => $download->position,
                'is_active' => $download->is_active,
            ])->values(),
            'category_ids' => $application->content?->categories->modelKeys() ?? [],
            'media' => $application->content?->media
                ?->filter(fn (Media $media) => in_array($media->pivot->role, self::MEDIA_ROLES, true))
                ->map(fn (Media $media) => [
                    'id' => $media->getKey(),
                    'role' => $media->pivot->role,
                    'position' => (int) $media->pivot->position,
                    'original_name' => $media->original_name,
                    'mime_type' => $media->mime_type,
                    'url' => Storage::disk($media->disk)->url($media->path),
                ])->values() ?? [],
            'created_at' => $application->created_at?->toISOString(),
            'updated_at' => $application->updated_at?->toISOString(),
        ];
    }
}
