<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Hides the URLs of modules that are switched off in config/cms.php. */
final class EnsureModuleEnabled
{
    private const ALIASES = ['audio-video-content' => 'audio-video'];

    public function handle(Request $request, Closure $next): Response
    {
        $segments = $request->segments();
        if (($segments[0] ?? '') === 'api') {
            $segments = array_slice($segments, 3); // api/v1/{public|admin}
        } elseif (($segments[0] ?? '') === 'admin') {
            array_shift($segments);
        }
        $module = self::ALIASES[$segments[0] ?? ''] ?? ($segments[0] ?? '');
        abort_if(in_array($module, config('cms.disabled_modules', []), true), 404);

        return $next($request);
    }
}
