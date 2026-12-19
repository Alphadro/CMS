<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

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
            'settings.*' => ['present'],
        ]);

        DB::transaction(function () use ($data): void {
            foreach ($data['settings'] as $key => $value) {
                if (! is_string($key) || ! preg_match('/^public\\.[a-z][a-z0-9_.-]{0,119}$/', $key)) {
                    throw ValidationException::withMessages([
                        'settings' => ['Only public site settings can be managed from the CMS panel. Store secrets in server environment configuration.'],
                    ]);
                }

                if (! is_null($value) && ! is_scalar($value)) {
                    throw ValidationException::withMessages([
                        "settings.{$key}" => ['A site setting must be a scalar value or null.'],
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
