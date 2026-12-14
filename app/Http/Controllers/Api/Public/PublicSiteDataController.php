<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Public;

use App\Models\Menu;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

final class PublicSiteDataController extends Controller
{
    public function menu(string $name, string $locale): JsonResponse
    {
        $menu = Menu::query()->where('name', $name)->where('locale', $locale)->with('items')->firstOrFail();

        return response()->json(['data' => [
            'name' => $menu->name,
            'locale' => $menu->locale,
            'items' => $menu->items->map(fn ($item) => [
                'id' => $item->getKey(),
                'parent_id' => $item->parent_id,
                'label' => $item->label,
                'url' => $item->url,
                'content_translation_id' => $item->content_translation_id,
                'position' => $item->position,
            ])->values(),
        ]]);
    }

    public function settings(): JsonResponse
    {
        $settings = Setting::query()->where('key', 'like', 'public.%')->orderBy('key')->get()
            ->mapWithKeys(fn (Setting $setting) => [substr($setting->key, 7) => $setting->value]);

        return response()->json(['data' => $settings]);
    }
}
