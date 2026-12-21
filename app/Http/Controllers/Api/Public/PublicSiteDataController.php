<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Public;

use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Media;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;

final class PublicSiteDataController extends Controller
{
    public function menu(string $name, string $locale): JsonResponse
    {
        $menu = Menu::query()
            ->where('name', $name)
            ->where('locale', $locale)
            ->with(['items.contentTranslation.content'])
            ->firstOrFail();

        $items = $menu->items->keyBy(fn (MenuItem $item) => $item->getKey());

        return response()->json(['data' => [
            'name' => $menu->name,
            'locale' => $menu->locale,
            'items' => $this->visibleItems($items, null, $menu->locale),
        ]]);
    }

    public function settings(): JsonResponse
    {
        $settings = Setting::query()->where('key', 'like', 'public.%')->orderBy('key')->get()
            ->mapWithKeys(fn (Setting $setting) => [substr($setting->key, 7) => $setting->value]);

        $logoId = $settings->get('logo_media_id');
        if (is_numeric($logoId)) {
            $logo = Media::query()->where('mime_type', 'like', 'image/%')->find((int) $logoId);
            if ($logo) {
                $settings->put('logo_url', Storage::disk($logo->disk)->url($logo->path));
            }
        }

        return response()->json(['data' => $settings]);
    }

    /**
     * Build the public menu tree. A menu item linked to an unpublished translation,
     * or nested below a hidden item, must not leak into the public navigation.
     */
    private function visibleItems($items, ?int $parentId, string $locale): array
    {
        return $items->filter(fn (MenuItem $item) => $item->parent_id === $parentId)
            ->sortBy(fn (MenuItem $item) => [$item->position, $item->getKey()])
            ->map(function (MenuItem $item) use ($items, $locale): ?array {
                $url = $item->url;

                if ($item->content_translation_id !== null) {
                    $translation = $item->contentTranslation;
                    if (! $translation || $translation->status !== 'published' || $translation->locale !== $locale) {
                        return null;
                    }

                    $prefix = match ($translation->content?->type) {
                        'page' => '/pages/',
                        'application' => '/applications/',
                        'audio', 'video' => '/audio-video/',
                        default => null,
                    };

                    if ($prefix === null) {
                        return null;
                    }

                    $url = $prefix.rawurlencode($translation->slug);
                }

                if (! is_string($url) || ! $this->isSafeUrl($url)) {
                    return null;
                }

                return [
                    'id' => $item->getKey(),
                    'parent_id' => $item->parent_id,
                    'label' => $item->label,
                    'url' => $url,
                    'content_translation_id' => $item->content_translation_id,
                    'position' => $item->position,
                    'children' => $this->visibleItems($items, $item->getKey(), $locale),
                ];
            })
            ->filter()
            ->values()
            ->all();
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
}
