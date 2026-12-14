<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

final class SettingController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => Setting::query()->orderBy('key')->get()->mapWithKeys(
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
                abort_if(! is_string($key) || ! preg_match('/^[a-z][a-z0-9_.-]{0,119}$/', $key), 422, 'Invalid setting key.');

                Setting::query()->updateOrCreate(
                    ['key' => $key],
                    ['value' => $value],
                );
            }
        });

        return $this->index();
    }
}
