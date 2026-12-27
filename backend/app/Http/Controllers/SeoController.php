<?php

namespace App\Http\Controllers;

use App\Models\CmsEntry;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Search-engine plumbing for the React site: a sitemap built from published CMS entries, and the
 * SPA shell served with each page's real title, description, canonical and hreflang already in the HTML,
 * so crawlers and link previews that do not run JavaScript still see the right metadata.
 */
class SeoController extends Controller
{
    public function sitemap(Request $request): Response
    {
        $base = rtrim($request->getSchemeAndHttpHost(), '/');
        $urls = [];
        foreach (CmsEntry::whereNotNull('published')->whereIn('kind', ['page', 'article'])->orderBy('kind')->orderBy('slug')->get() as $entry) {
            $path = match (true) {
                $entry->kind === 'article' => '/articles/'.$entry->slug,
                $entry->slug === 'home' => '/',
                default => '/'.$entry->slug,
            };
            $urls[] = [$path, $entry->updated_at];
        }
        if (CmsEntry::whereNotNull('published')->where('kind', 'article')->exists()) {
            $urls[] = ['/articles', CmsEntry::whereNotNull('published')->where('kind', 'article')->max('updated_at')];
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">'."\n";
        foreach ($urls as [$path, $updated]) {
            $en = $base.$path;
            $ar = $base.($path === '/' ? '/ar' : '/ar'.$path);
            foreach ([$en, $ar] as $loc) {
                $xml .= '  <url><loc>'.e($loc).'</loc>'
                    .($updated ? '<lastmod>'.\Illuminate\Support\Carbon::parse($updated)->toDateString().'</lastmod>' : '')
                    .'<xhtml:link rel="alternate" hreflang="en" href="'.e($en).'"/>'
                    .'<xhtml:link rel="alternate" hreflang="ar" href="'.e($ar).'"/>'
                    .'<xhtml:link rel="alternate" hreflang="x-default" href="'.e($en).'"/>'
                    .'</url>'."\n";
            }
        }
        $xml .= '</urlset>'."\n";

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=utf-8', 'Cache-Control' => 'public, max-age=3600']);
    }

    /** The built React index.html with this page's metadata filled in. */
    public function page(Request $request): Response
    {
        $index = config('cms.spa_index');
        abort_unless($index && is_file($index), 404);

        $raw = '/'.trim($request->path(), '/');
        abort_if(preg_match('/\.[A-Za-z0-9]{1,6}$/', $raw), 404); // a missing asset, not a page
        $lang = $raw === '/ar' || str_starts_with($raw, '/ar/') ? 'ar' : 'en';
        $path = $lang === 'ar' ? (substr($raw, 3) ?: '/') : $raw;
        $base = rtrim($request->getSchemeAndHttpHost(), '/');
        $urlFor = fn (string $l) => $base.($l === 'ar' ? ($path === '/' ? '/ar' : '/ar'.$path) : $path);

        $published = CmsEntry::query()->whereNotNull('published');
        $settings = (clone $published)->where(['kind' => 'settings', 'slug' => 'site'])->value('published') ?? [];
        $merge = fn (?array $local, ?array $english) => array_filter($local ?? [], fn ($v) => $v !== null && $v !== '') + ($english ?? []);
        $site = $merge($settings[$lang] ?? null, $settings['en'] ?? null);
        $title = $site['seoTitle'] ?? 'AGverse';
        $description = $site['seoDescription'] ?? '';
        $image = null;
        $type = 'website';
        $jsonLd = null;
        $status = 200;

        if (str_starts_with($path, '/articles/')) {
            $entry = (clone $published)->where(['kind' => 'article', 'slug' => substr($path, 10)])->first();
            $article = $entry ? $merge($entry->published[$lang] ?? null, $entry->published['en'] ?? null) : null;
            if ($article) {
                $title = ($article['seoTitle'] ?? '') ?: ($article['title'] ?? $title);
                $description = ($article['seoDescription'] ?? '') ?: ($article['summary'] ?? $description);
                $image = $article['cover'] ?? null;
                $type = 'article';
                $jsonLd = [
                    '@context' => 'https://schema.org',
                    '@type' => 'Article',
                    'headline' => $article['title'] ?? $title,
                    'description' => $description,
                    'datePublished' => $entry->created_at?->toIso8601String(),
                    'dateModified' => $entry->updated_at?->toIso8601String(),
                    'inLanguage' => $lang,
                    'author' => ['@type' => 'Organization', 'name' => $site['brand'] ?? 'AGverse'],
                    'publisher' => ['@type' => 'Organization', 'name' => $site['brand'] ?? 'AGverse'],
                ] + ($image ? ['image' => str_starts_with($image, '/') ? $base.$image : $image] : []);
            } else {
                $status = 404;
            }
        } elseif ($path === '/articles') {
            $title = ($lang === 'ar' ? 'المقالات' : 'Articles').' | '.($site['brand'] ?? 'AGverse');
        } else {
            $entry = (clone $published)->where(['kind' => 'page', 'slug' => $path === '/' ? 'home' : ltrim($path, '/')])->first();
            $meta = $entry ? $merge($entry->published['content'][$lang]['meta'] ?? null, $entry->published['content']['en']['meta'] ?? null) : null;
            if ($entry) {
                $title = ($meta['title'] ?? '') ?: $title;
                $description = ($meta['description'] ?? '') ?: $description;
            } else {
                $status = 404;
            }
        }

        $html = file_get_contents($index);
        $set = function (string $html, string $pattern, string $value): string {
            return preg_replace_callback($pattern, fn ($m) => $m[1].e($value).$m[2], $html);
        };
        $html = preg_replace('~<title>.*?</title>~s', '<title>'.e($title).'</title>', $html, 1);
        $html = preg_replace('~<html lang="[^"]*"~', '<html lang="'.$lang.'" dir="'.($lang === 'ar' ? 'rtl' : 'ltr').'"', $html, 1);
        foreach (['name="title"', 'property="og:title"', 'property="twitter:title"'] as $attr) {
            $html = $set($html, '~(<meta '.preg_quote($attr, '~').' content=")[^"]*(")~', $title);
        }
        foreach (['name="description"', 'property="og:description"', 'property="twitter:description"'] as $attr) {
            $html = $set($html, '~(<meta '.preg_quote($attr, '~').' content=")[^"]*(")~', $description);
        }
        foreach (['property="og:url"', 'property="twitter:url"'] as $attr) {
            $html = $set($html, '~(<meta '.preg_quote($attr, '~').' content=")[^"]*(")~', $urlFor($lang));
        }
        if ($image) {
            $absolute = str_starts_with($image, '/') ? $base.$image : $image;
            foreach (['property="og:image"', 'property="twitter:image"'] as $attr) {
                $html = $set($html, '~(<meta '.preg_quote($attr, '~').' content=")[^"]*(")~', $absolute);
            }
        }
        $html = $set($html, '~(<meta property="og:type" content=")[^"]*(")~', $type);
        $html = $set($html, '~(<meta property="og:locale" content=")[^"]*(")~', $lang === 'ar' ? 'ar_AE' : 'en_US');
        $html = $set($html, '~(<link rel="canonical" href=")[^"]*(")~', $urlFor($lang));

        $head = '<link rel="alternate" hreflang="en" href="'.e($urlFor('en')).'" />'
            .'<link rel="alternate" hreflang="ar" href="'.e($urlFor('ar')).'" />'
            .'<link rel="alternate" hreflang="x-default" href="'.e($urlFor('en')).'" />';
        if ($status === 404) {
            $head .= '<meta name="robots" content="noindex" />';
        }
        if ($jsonLd) {
            $head .= '<script type="application/ld+json">'.json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG).'</script>';
        }
        $html = str_replace('</head>', $head."\n</head>", $html);

        return response($html, $status, ['Content-Type' => 'text/html; charset=utf-8', 'Cache-Control' => 'no-cache']);
    }
}
