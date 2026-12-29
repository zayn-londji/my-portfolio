<?php

namespace App\Http\Controllers;

use App\Models\SiteSetting;
use App\Services\SeoService;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class SeoController extends Controller
{
    public function sitemap(SeoService $seo): Response
    {
        $xml = Cache::remember('zayn_seo_sitemap_xml', 3600, function () use ($seo): string {
            $entries = $seo->sitemapEntries();
            $out = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
            $out .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">'."\n";

            foreach ($entries as $entry) {
                $loc = htmlspecialchars($entry['loc'], ENT_XML1 | ENT_COMPAT, 'UTF-8');
                $out .= "  <url>\n";
                $out .= "    <loc>{$loc}</loc>\n";
                if (! empty($entry['lastmod'])) {
                    $lastmod = htmlspecialchars($entry['lastmod'], ENT_XML1 | ENT_COMPAT, 'UTF-8');
                    $out .= "    <lastmod>{$lastmod}</lastmod>\n";
                }
                $out .= "    <changefreq>{$entry['changefreq']}</changefreq>\n";
                $out .= "    <priority>{$entry['priority']}</priority>\n";
                if (! empty($entry['image'])) {
                    $imgLoc = htmlspecialchars($entry['image'], ENT_XML1 | ENT_COMPAT, 'UTF-8');
                    $out .= "    <image:image>\n";
                    $out .= "      <image:loc>{$imgLoc}</image:loc>\n";
                    if (! empty($entry['image_title'])) {
                        $imgTitle = htmlspecialchars($entry['image_title'], ENT_XML1 | ENT_COMPAT, 'UTF-8');
                        $out .= "      <image:title>{$imgTitle}</image:title>\n";
                    }
                    $out .= "    </image:image>\n";
                }
                $out .= "  </url>\n";
            }

            $out .= "</urlset>\n";

            return $out;
        });

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    public function robots(SeoService $seo): Response
    {
        return response($seo->robotsTxt(), 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    public function llms(SeoService $seo): Response
    {
        abort_unless(SiteSetting::bool('seo_enable_llms_txt', true), 404);

        return response($seo->llmsTxt(), 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    public function manifest(SeoService $seo): Response
    {
        $siteName = (string) SiteSetting::get('site_name', 'Zayn LONDJI');
        $description = (string) SiteSetting::get('default_meta_description', '');

        $manifest = [
            'id' => '/',
            'name' => $siteName,
            'short_name' => $siteName,
            'description' => $description,
            'start_url' => '/',
            'display' => 'standalone',
            'dir' => 'ltr',
            'background_color' => '#f5f5e9',
            'theme_color' => '#0d1118',
            'lang' => 'fr',
            'categories' => ['business', 'productivity'],
            'icons' => [
                [
                    'src' => $seo->baseUrl().'/images/brand/icon-192.png',
                    'sizes' => '192x192',
                    'type' => 'image/png',
                    'purpose' => 'any',
                ],
                [
                    'src' => $seo->baseUrl().'/images/brand/icon-192.png',
                    'sizes' => '192x192',
                    'type' => 'image/png',
                    'purpose' => 'maskable',
                ],
                [
                    'src' => $seo->baseUrl().'/images/brand/icon-512.png',
                    'sizes' => '512x512',
                    'type' => 'image/png',
                    'purpose' => 'any',
                ],
                [
                    'src' => $seo->baseUrl().'/images/brand/icon-512.png',
                    'sizes' => '512x512',
                    'type' => 'image/png',
                    'purpose' => 'maskable',
                ],
            ],
        ];

        return response(
            json_encode($manifest, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
            200,
            [
                'Content-Type' => 'application/manifest+json; charset=UTF-8',
                'Cache-Control' => 'public, max-age=86400',
            ]
        );
    }

    public function indexNowKey(string $key): Response
    {
        $configured = trim((string) SiteSetting::get('seo_indexnow_key', ''));

        abort_unless($configured !== '' && hash_equals($configured, $key), 404);

        return response($configured, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
