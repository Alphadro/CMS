<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Models\Application;
use App\Models\Category;
use App\Models\Content;
use App\Models\Media;
use Illuminate\View\View;

final class AdminDashboardController
{
    public function __invoke(): View
    {
        return view('admin.dashboard', [
            'stats' => [
                'pages' => Content::query()->where('type', 'page')->count(),
                'applications' => Application::query()->count(),
                'media' => Media::query()->count(),
                'audio_video' => Content::query()->whereIn('type', ['audio', 'video'])->count(),
                'categories' => Category::query()->count(),
            ],
        ]);
    }

    public function module(string $module): View
    {
        abort_unless(in_array($module, ['pages', 'applications', 'media', 'audio-video', 'categories', 'menus', 'settings', 'application-reports'], true), 404);

        if ($module === 'menus') {
            return view('admin.menus');
        }

        if ($module === 'settings') {
            return view('admin.site-settings');
        }

        return view('admin.module', ['module' => $module]);
    }
}
