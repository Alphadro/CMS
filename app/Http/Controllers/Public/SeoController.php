<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Models\ContentTranslation;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;

final class SeoController extends Controller
{
    public function robots(): Response
    {
        $sitemap = rtrim((string) config('app.url'), '/').'/sitemap.xml';

        return response(
            "User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /login\nDisallow: /api/\nSitemap: {$sitemap}\n",
            200,
            ['Content-Type' => 'text/plain; charset=UTF-8']
        );
    }

    public function sitemap(): Response
    {
        $origin = rtrim((string) config('app.url'), '/');
        $urls = [
            ['loc' => $origin.'/', 'changefreq' => 'daily', 'priority' => '1.0'],
            ['loc' => $origin.'/applications', 'changefreq' => 'daily', 'priority' => '0.9'],
            ['loc' => $origin.'/audio-video', 'changefreq' => 'daily', 'priority' => '0.8'],
            ['loc' => $origin.'/pages', 'changefreq' => 'weekly', 'priority' => '0.6'],
        ];

        $published = ContentTranslation::query()
            ->where('status', 'published')
            ->whereHas('content', fn ($q) => $q->whereIn('type', ['page', 'application', 'audio', 'video']))
            ->with('content:id,type,updated_at')
            ->orderByDesc('published_at')
            ->get();

        foreach ($published as $translation) {
            $prefix = match ($translation->content?->type) {
                'page' => '/pages/',
                'application' => '/applications/',
                'audio', 'video' => '/audio-video/',
                default => null,
            };
            if ($prefix === null || $translation->slug === '') {
                continue;
            }

            $urls[] = [
                'loc' => $origin.$prefix.rawurlencode($translation->slug),
                'lastmod' => optional($translation->published_at ?? $translation->content?->updated_at)?->toAtomString(),
                'changefreq' => 'weekly',
                'priority' => $translation->content?->type === 'application' ? '0.8' : '0.6',
            ];
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach ($urls as $url) {
            $xml .= '  <url>'
                .'<loc>'.e($url['loc']).'</loc>'
                .(isset($url['lastmod']) && $url['lastmod'] ? '<lastmod>'.e($url['lastmod']).'</lastmod>' : '')
                .'<changefreq>'.e($url['changefreq']).'</changefreq>'
                .'<priority>'.e($url['priority']).'</priority>'
                .'</url>'."\n";
        }
        $xml .= '</urlset>';

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
