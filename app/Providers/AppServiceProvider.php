<?php

declare(strict_types=1);

namespace App\Providers;

use App\Application\Identity\UserAccountRepository;
use App\Infrastructure\Identity\EloquentUserAccountRepository;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        RateLimiter::for('login', function (Request $request): Limit {
            $email = mb_strtolower((string) $request->input('email'));

            return Limit::perMinutes(15, 10)->by($email.'|'.$request->ip());
        });

        RateLimiter::for('public-api', fn (Request $request): Limit => Limit::perMinute(
            (int) config('cms.rate_limits.public_api'),
        )->by($request->ip()));

        RateLimiter::for('application-views', fn (Request $request): Limit => Limit::perMinute(
            (int) config('cms.rate_limits.application_views'),
        )->by($request->ip().'|'.$request->route('slug')));

        RateLimiter::for('admin-api', fn (Request $request): Limit => Limit::perMinute(
            (int) config('cms.rate_limits.admin_api'),
        )->by((string) ($request->user()?->getKey() ?? $request->ip())));
    }

    public function register(): void
    {
        $this->app->bind(UserAccountRepository::class, EloquentUserAccountRepository::class);
    }
}
