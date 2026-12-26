<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\ContentTranslation;
use Illuminate\Http\Response;
use Illuminate\View\View;

final class PublicPageController
{
    private const SECTIONS = [
        'pages' => ['types' => ['page'], 'title' => 'رویدادها و مطالب'],
        'applications' => ['types' => ['application'], 'title' => 'نرم‌افزارهای مذهبی'],
        'audio-video' => ['types' => ['audio', 'video'], 'title' => 'نوا و کلیپ'],
    ];

    public function content(string $section, ?string $slug = null): View
    {
        $title = self::SECTIONS[$section]['title'];
        $description = 'یافاطمه؛ نرم‌افزارهای مذهبی، دعا، نوا و کلیپ';

        if ($slug !== null) {
            // SEO tags are optional: the page itself still loads through the API.
            $translation = rescue(fn () => ContentTranslation::query()
                ->where('slug', $slug)->where('locale', 'fa')->where('status', 'published')
                ->whereHas('content', fn ($q) => $q->whereIn('type', self::SECTIONS[$section]['types']))
                ->first(), null, false);
            $title = $translation?->seo_title ?: ($translation?->title ?: $title);
            $description = $translation?->seo_description ?: ($translation?->excerpt ?: $description);
        }

        return view('public.content', ['title' => $title, 'description' => $description, 'section' => $section, 'slug' => $slug]);
    }

    public function sitemap(): Response
    {
        $urls = collect(['/', '/applications', '/audio-video', '/pages', '/contact'])->map(fn ($path) => url($path));
        $prefixes = ['page' => 'pages', 'application' => 'applications', 'audio' => 'audio-video', 'video' => 'audio-video'];

        ContentTranslation::query()->where('locale', 'fa')->where('status', 'published')->with('content')->get()
            ->each(function (ContentTranslation $t) use ($urls, $prefixes): void {
                if (isset($prefixes[$t->content->type])) {
                    $urls->push(url($prefixes[$t->content->type].'/'.rawurlencode($t->slug)));
                }
            });

        $xml = '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'
            .$urls->map(fn ($u) => '<url><loc>'.e($u).'</loc></url>')->implode('').'</urlset>';

        return response($xml)->header('Content-Type', 'application/xml');
    }

    public function robots(): Response
    {
        return response("User-agent: *\nDisallow: /admin\nDisallow: /login\nSitemap: ".url('/sitemap.xml')."\n")
            ->header('Content-Type', 'text/plain');
    }
}
