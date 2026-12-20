<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Product;
use Illuminate\Http\Response;

/**
 * /sitemap.xml for search engines. English pages only for now; the translated pages are
 * still found through the hreflang links every page carries.
 */
class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        abort_unless(\App\Support\Locales::isDefault(), 404);

        $urls = collect([
            ['loc' => route('home'), 'priority' => '1.0'],
            ['loc' => route('shop.index'), 'priority' => '0.9'],
            ['loc' => route('free-patterns.index')],
            ['loc' => route('learn.index')],
            ['loc' => route('blog.index')],
            ['loc' => route('reviews.index')],
            ['loc' => route('pages.show', 'about')],
            ['loc' => route('pages.show', 'contact')],
            ['loc' => route('pages.show', 'commercial-license')],
        ]);

        // Terms and Privacy once the seller details are filled in (all three document languages).
        if (\App\Services\Legal\LegalData::ready()) {
            foreach (['terms', 'privacy'] as $doc) {
                foreach (array_keys(\App\Services\Legal\LegalData::LOCALES) as $lang) {
                    $urls->push(['loc' => LegalController::url($doc, $lang)]);
                }
            }
        }

        Category::query()->where('is_active', true)->whereHas('catalogProducts', fn ($q) => $q->shop())
            ->orderBy('sort_order')->get(['id', 'code', 'updated_at'])
            ->each(fn ($c) => $urls->push(['loc' => route('shop.category', $c), 'lastmod' => $c->updated_at, 'priority' => '0.8']));

        Collection::query()->orderBy('sort_order')->get(['id', 'code', 'updated_at'])
            ->each(fn ($c) => $urls->push(['loc' => route('shop.collection', $c), 'lastmod' => $c->updated_at]));

        Product::query()->shop()->orderBy('sort_order')->get(['id', 'code', 'updated_at'])
            ->each(fn ($p) => $urls->push(['loc' => route('shop.show', $p), 'lastmod' => $p->updated_at, 'priority' => '0.8']));

        BlogPost::query()->published()->latest('published_at')->get(['id', 'code', 'updated_at'])
            ->each(fn ($p) => $urls->push(['loc' => route('blog.show', $p->code), 'lastmod' => $p->updated_at]));

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach ($urls as $url) {
            $xml .= '  <url><loc>'.e($url['loc']).'</loc>'
                .(! empty($url['lastmod']) ? '<lastmod>'.$url['lastmod']->toAtomString().'</lastmod>' : '')
                .(! empty($url['priority']) ? '<priority>'.$url['priority'].'</priority>' : '')
                ."</url>\n";
        }
        $xml .= "</urlset>\n";

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
