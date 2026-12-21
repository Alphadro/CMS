<?php

declare(strict_types=1);

namespace App\\Http\\Controllers\\Api\\Admin;

use App\\Models\\Media;
use App\\Models\\Setting;
use Illuminate\\Http\\JsonResponse;
use Illuminate\\Http\\Request;
use Illuminate\\Routing\\Controller;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Validation\\ValidationException;

final class SettingController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => Setting::query()->where('key', 'like', 'public.%')->orderBy('key')->get()->mapWithKeys(
                fn (Setting $setting) => [$setting->key => $setting->value]
            ),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'settings' => ['required', 'array', 'min:1', 'max:100'],
        ]);

        DB::transaction(function () use ($data): void {
            foreach ($data['settings'] as $key => $value) {
                if (! is_string($key) || ! preg_match('/^public\\.[a-z][a-z0-9_.-]{0,119}$/', $key)) {
                    throw ValidationException::withMessages([
                        'settings' => ['Only public site settings can be managed from the CMS panel. Store secrets in server environment configuration.'],
                    ]);
                }

                // An empty logo selection means "remove the logo"; do not write SQL NULL
                // into the non-null settings.value column.
                if ($key === 'public.logo_media_id' && ($value === null || $value === '')) {
                    Setting::query()->where('key', $key)->delete();
                    continue;
                }

                if ($value === null) {
                    throw ValidationException::withMessages([
                        "settings.{$key}" => ['A site setting cannot be null. Send an empty string or omit the setting instead.'],
                    ]);
                }

                if ($key === 'public.logo_media_id') {
                    $logoId = filter_var($value, FILTER_VALIDATE_INT);
                    if ($logoId === false || $logoId < 1
                        || ! Media::query()->where('mime_type', 'like', 'image/%')->whereKey($logoId)->exists()) {
                        throw ValidationException::withMessages([
                            "settings.{$key}" => ['The site logo must reference an existing image in the media library.'],
                        ]);
                    }
                }

                if (! is_scalar($value)) {
                    throw ValidationException::withMessages([
                        "settings.{$key}" => ['A site setting must be a scalar value.'],
                    ]);
                }

                if (is_string($value) && mb_strlen($value) > 10000) {
                    throw ValidationException::withMessages([
                        "settings.{$key}" => ['A site setting cannot exceed 10,000 characters.'],
                    ]);
                }

                Setting::query()->updateOrCreate(
                    ['key' => $key],
                    ['value' => $value],
                );
            }
        });

        return $this->index();
    }
}
