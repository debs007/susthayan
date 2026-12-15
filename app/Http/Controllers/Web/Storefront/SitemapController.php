<?php

namespace App\Http\Controllers\Web\Storefront;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * sitemap.xml lists every page search engines should know about - the
 * shop, each category and every active product - and robots.txt points
 * them to it while keeping them out of the staff portals.
 */
class SitemapController extends Controller
{
    public function sitemap(): Response
    {
        $xml = Cache::remember('storefront.sitemap', 6 * 3600, function () {
            $urls = [
                ['loc' => route('storefront.home'), 'priority' => '1.0', 'changefreq' => 'daily'],
                ['loc' => route('storefront.categories'), 'priority' => '0.8', 'changefreq' => 'weekly'],
                ['loc' => route('storefront.products.index'), 'priority' => '0.8', 'changefreq' => 'daily'],
                ['loc' => route('storefront.offers'), 'priority' => '0.6', 'changefreq' => 'daily'],
                ['loc' => route('storefront.lab-tests'), 'priority' => '0.6', 'changefreq' => 'weekly'],
                ['loc' => route('storefront.appointments'), 'priority' => '0.5', 'changefreq' => 'weekly'],
                ['loc' => route('storefront.health-articles'), 'priority' => '0.5', 'changefreq' => 'weekly'],
            ];

            foreach (DB::table('categories')->where('is_active', true)->orderBy('id')->get(['id', 'updated_at']) as $category) {
                $urls[] = [
                    'loc' => route('storefront.products.index', ['category_id' => $category->id]),
                    'lastmod' => $category->updated_at,
                    'priority' => '0.7',
                    'changefreq' => 'weekly',
                ];
            }

            foreach (DB::table('products')->where('is_active', true)->select(['id', 'updated_at'])->lazyById(1000, 'id') as $product) {
                $urls[] = [
                    'loc' => route('storefront.products.show', $product->id),
                    'lastmod' => $product->updated_at,
                    'priority' => '0.6',
                    'changefreq' => 'weekly',
                ];
            }

            $out = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
            foreach (array_slice($urls, 0, 50000) as $u) {
                $out .= '  <url><loc>'.e($u['loc']).'</loc>'
                    .(! empty($u['lastmod']) ? '<lastmod>'.date('Y-m-d', strtotime((string) $u['lastmod'])).'</lastmod>' : '')
                    .'<changefreq>'.$u['changefreq'].'</changefreq><priority>'.$u['priority'].'</priority></url>'."\n";
            }

            return $out.'</urlset>'."\n";
        });

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Disallow: /admin',
            'Disallow: /franchise',
            'Disallow: /sa/',
            'Disallow: /login',
            'Disallow: /account',
            'Disallow: /cart',
            'Disallow: /checkout',
            'Disallow: /orders',
            'Disallow: /health-records',
            'Disallow: /livewire',
            '',
            'Sitemap: '.url('/sitemap.xml'),
        ];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
