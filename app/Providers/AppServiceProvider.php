<?php

namespace App\Providers;

use App\Models\Category;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Outgoing HTTPS (Etsy, Gemini): CA bundle from HTTP_CA_BUNDLE or storage/certs/cacert.pem when PHP has none.
        \Illuminate\Support\Facades\Http::globalOptions(['verify' => \App\Support\HttpSslConfig::verify()]);

        // Short names in *_type columns. Shared with smm-admin, which uses the same database.
        \Illuminate\Database\Eloquent\Relations\Relation::morphMap([
            'product' => \App\Models\Product::class,
            'blog_post' => \App\Models\BlogPost::class,
            'page' => \App\Models\Page::class,
            'shop' => \App\Models\Shop::class,
            'category' => \App\Models\Category::class,
            'media' => \App\Models\Media::class,
        ]);

        // Shop sections for the header sub-menu and the footer.
        View::composer(['components.site-header', 'components.site-footer'], function ($view) {
            static $sections = null;

            $sections ??= rescue(
                fn () => Category::query()
                    ->where('is_active', true)
                    ->whereNull('parent_id')
                    ->whereHas('catalogProducts', fn ($q) => $q->shop())
                    ->orderBy('sort_order')
                    ->get(['id', 'code', 'name']),
                collect(),
                false,
            );

            $view->with('navSections', $sections);
        });

        View::composer('components.site-footer', function ($view) {
            $view->with('salesEnabled', \App\Models\SiteSetting::salesEnabled());
        });

        View::composer('components.site-header', function ($view) {
            $salesEnabled = \App\Models\SiteSetting::salesEnabled();
            $view->with('salesEnabled', $salesEnabled);
            $view->with('cartCount', $salesEnabled ? rescue(fn () => \App\Services\Cart::current()->count(), 0, false) : 0);
        });
    }
}
