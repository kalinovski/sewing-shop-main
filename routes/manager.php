<?php

use App\Http\Controllers\Manager\AuthController;
use App\Http\Controllers\Manager\BlogPostController;
use App\Http\Controllers\Manager\BlogPostMediaController;
use App\Http\Controllers\Manager\CategoryController;
use App\Http\Controllers\Manager\CollectionController;
use App\Http\Controllers\Manager\DashboardController;
use App\Http\Controllers\Manager\EtsyStatsController;
use App\Http\Controllers\Manager\GiftCardController;
use App\Http\Controllers\Manager\NewsletterSubscriberController;
use App\Http\Controllers\Manager\FaqController;
use App\Http\Controllers\Manager\PageController;
use App\Http\Controllers\Manager\PageMediaController;
use App\Http\Controllers\Manager\ProductAssetController;
use App\Http\Controllers\Manager\ProductBundleController;
use App\Http\Controllers\Manager\ProductController;
use App\Http\Controllers\Manager\ProductCoverController;
use App\Http\Controllers\Manager\ProductEtsyController;
use App\Http\Controllers\Manager\ProductMediaController;
use App\Http\Controllers\Manager\SanitiseController;
use App\Http\Controllers\Manager\SettingsController;
use App\Http\Controllers\Manager\ShopController;
use App\Http\Controllers\Manager\ShopMediaController;
use App\Http\Controllers\Manager\SpaController;
use Illuminate\Support\Facades\Route;

Route::middleware('web')
    ->prefix('manager')
    ->group(function () {
        Route::prefix('api')->group(function () {
            Route::get('/user', [AuthController::class, 'user']);
            Route::post('/login', [AuthController::class, 'login']);

            Route::middleware(['auth', 'admin'])->group(function () {
                Route::post('/logout', [AuthController::class, 'logout']);
                Route::put('/profile', [AuthController::class, 'updateProfile']);
                Route::put('/password', [AuthController::class, 'updatePassword']);

                Route::get('/catalog/meta', [ProductController::class, 'meta']);
                Route::get('/products', [ProductController::class, 'index']);
                Route::post('/products/batch', [ProductController::class, 'batch']);
                Route::post('/products/etsy/parse', [ProductEtsyController::class, 'parse']);
                Route::post('/products/etsy/import', [ProductEtsyController::class, 'import']);
                Route::post('/products/{product}/etsy/fill', [ProductEtsyController::class, 'fill'])->whereNumber('product');
                Route::post('/keywords/suggest', [ProductController::class, 'suggestKeywords']);
                Route::get('/stats', [EtsyStatsController::class, 'summary']);
                Route::get('/analytics', [\App\Http\Controllers\Manager\BusinessAnalyticsController::class, 'show']);
                Route::post('/analytics/import', [\App\Http\Controllers\Manager\BusinessAnalyticsController::class, 'import']);
                Route::get('/health', [\App\Http\Controllers\Manager\HealthCheckController::class, 'show']);
                Route::get('/health/products/{product}', [\App\Http\Controllers\Manager\HealthCheckController::class, 'product'])->whereNumber('product');
                Route::patch('/health/products/{product}', [\App\Http\Controllers\Manager\HealthCheckController::class, 'fix'])->whereNumber('product');
                Route::get('/dashboard/top-sellers', [DashboardController::class, 'topSellers']);
                Route::get('/dashboard/top-sellers.pdf', [DashboardController::class, 'topSellersPdf']);
                Route::get('/products/{product}/sales', [DashboardController::class, 'productSales'])->whereNumber('product');
                Route::get('/etsy-orders/{order}/buyer', [DashboardController::class, 'buyerOrders'])->whereNumber('order');
                Route::get('/buyers', [\App\Http\Controllers\Manager\BuyerController::class, 'index']);
                Route::get('/buyers/{customer}', [\App\Http\Controllers\Manager\BuyerController::class, 'show'])->whereNumber('customer');
                Route::post('/stats/import', [EtsyStatsController::class, 'import']);
                Route::post('/stats/rewind', [EtsyStatsController::class, 'rewind']);
                Route::get('/sanitise', [SanitiseController::class, 'summary']);
                Route::get('/sanitise/unlinked-sales', [SanitiseController::class, 'unlinkedSales']);
                Route::post('/sanitise/unlinked-sales/link', [SanitiseController::class, 'linkSales']);
                Route::post('/products/{product}/keywords/generate', [ProductController::class, 'generateKeywords'])->whereNumber('product');
                Route::post('/products/{product}/filters/generate', [ProductController::class, 'generateFilters'])->whereNumber('product');
                Route::post('/products', [ProductController::class, 'store']);
                Route::get('/products/{product}', [ProductController::class, 'show'])->whereNumber('product');
                Route::put('/products/{product}', [ProductController::class, 'update'])->whereNumber('product');
                Route::delete('/products/{product}', [ProductController::class, 'destroy'])->whereNumber('product');

                Route::post('/products/{product}/media/{media}/promo', [ProductCoverController::class, 'generate'])->whereNumber(['product', 'media']);
                // Private working files (CorelDRAW sources, sale PDFs): uploaded in chunks, downloadable only here.
                Route::get('/products/{product:id}/translations', [\App\Http\Controllers\Manager\ProductTranslationController::class, 'show'])->whereNumber('product');
                Route::put('/products/{product:id}/translations/{locale}', [\App\Http\Controllers\Manager\ProductTranslationController::class, 'update'])->whereNumber('product')->where('locale', '[a-z]{2}');
                Route::post('/products/{product:id}/translations/machine', [\App\Http\Controllers\Manager\ProductTranslationController::class, 'machine'])->whereNumber('product');
                Route::put('/products/{product}/bundle-items', [ProductBundleController::class, 'update'])->whereNumber('product');
                Route::get('/products/{product}/assets', [ProductAssetController::class, 'index'])->whereNumber('product');
                Route::post('/products/{product}/assets/chunk', [ProductAssetController::class, 'chunk'])->whereNumber('product');
                Route::get('/products/{product}/assets/{asset}/download', [ProductAssetController::class, 'download'])->whereNumber(['product', 'asset']);
                Route::post('/products/{product}/assets/share', [ProductAssetController::class, 'share'])->whereNumber('product');
                Route::get('/products/{product}/assets/shares', [ProductAssetController::class, 'shares'])->whereNumber('product');
                Route::get('/products/{product}/assets/{asset}/view', [ProductAssetController::class, 'view'])->whereNumber(['product', 'asset']);
                Route::delete('/products/{product}/assets/{asset}', [ProductAssetController::class, 'destroy'])->whereNumber(['product', 'asset']);
                Route::get('/products/{product}/media', [ProductMediaController::class, 'index'])->whereNumber('product');
                Route::post('/products/{product}/media', [ProductMediaController::class, 'store'])->whereNumber('product');
                Route::put('/products/{product}/media/reorder', [ProductMediaController::class, 'reorder'])->whereNumber('product');
                Route::put('/products/{product}/media/{media}', [ProductMediaController::class, 'update'])->whereNumber(['product', 'media']);
                Route::post('/products/{product}/media/{media}/main', [ProductMediaController::class, 'setMain'])->whereNumber(['product', 'media']);
                Route::delete('/products/{product}/media/{media}', [ProductMediaController::class, 'destroy'])->whereNumber(['product', 'media']);

                Route::get('/blog/meta', [BlogPostController::class, 'meta']);
                Route::get('/blog-posts', [BlogPostController::class, 'index']);
                Route::post('/blog-posts', [BlogPostController::class, 'store']);
                Route::get('/blog-posts/{blogPost}', [BlogPostController::class, 'show'])->whereNumber('blogPost');
                Route::put('/blog-posts/{blogPost}', [BlogPostController::class, 'update'])->whereNumber('blogPost');
                Route::delete('/blog-posts/{blogPost}', [BlogPostController::class, 'destroy'])->whereNumber('blogPost');

                Route::get('/blog-posts/{blogPost}/media', [BlogPostMediaController::class, 'index'])->whereNumber('blogPost');
                Route::post('/blog-posts/{blogPost}/media', [BlogPostMediaController::class, 'store'])->whereNumber('blogPost');
                Route::put('/blog-posts/{blogPost}/media/reorder', [BlogPostMediaController::class, 'reorder'])->whereNumber('blogPost');
                Route::put('/blog-posts/{blogPost}/media/{media}', [BlogPostMediaController::class, 'update'])->whereNumber(['blogPost', 'media']);
                Route::post('/blog-posts/{blogPost}/media/{media}/main', [BlogPostMediaController::class, 'setMain'])->whereNumber(['blogPost', 'media']);
                Route::delete('/blog-posts/{blogPost}/media/{media}', [BlogPostMediaController::class, 'destroy'])->whereNumber(['blogPost', 'media']);

                Route::get('/faq', [FaqController::class, 'index']);
                Route::post('/faq', [FaqController::class, 'store']);
                Route::put('/faq/reorder', [FaqController::class, 'reorder']);
                Route::post('/faq/translate', [FaqController::class, 'translate']);
                Route::put('/faq/{faq}', [FaqController::class, 'update'])->whereNumber('faq');
                Route::put('/faq/{faq}/published', [FaqController::class, 'publish'])->whereNumber('faq');
                Route::delete('/faq/{faq}', [FaqController::class, 'destroy'])->whereNumber('faq');
                Route::post('/faq/sections', [FaqController::class, 'storeSection']);
                Route::put('/faq/sections/reorder', [FaqController::class, 'reorderSections']);
                Route::put('/faq/sections/{section}', [FaqController::class, 'updateSection'])->whereNumber('section');
                Route::put('/faq/sections/{section}/published', [FaqController::class, 'publishSection'])->whereNumber('section');
                Route::delete('/faq/sections/{section}', [FaqController::class, 'destroySection'])->whereNumber('section');
                Route::get('/pages/meta', [PageController::class, 'meta']);
                Route::get('/pages', [PageController::class, 'index']);
                Route::post('/pages', [PageController::class, 'store']);
                Route::get('/pages/{page}', [PageController::class, 'show'])->whereNumber('page');
                Route::put('/pages/{page}', [PageController::class, 'update'])->whereNumber('page');
                Route::delete('/pages/{page}', [PageController::class, 'destroy'])->whereNumber('page');
                Route::get('/pages/blocks/context', [\App\Http\Controllers\Manager\PageBlocksController::class, 'context']);
                Route::put('/pages/{page:id}/blocks', [\App\Http\Controllers\Manager\PageBlocksController::class, 'update'])->whereNumber('page');
                Route::post('/pages/{page:id}/blocks/preview', [\App\Http\Controllers\Manager\PageBlocksController::class, 'preview'])->whereNumber('page');

                Route::get('/pages/{page}/media', [PageMediaController::class, 'index'])->whereNumber('page');
                Route::post('/pages/{page}/media', [PageMediaController::class, 'store'])->whereNumber('page');
                Route::put('/pages/{page}/media/reorder', [PageMediaController::class, 'reorder'])->whereNumber('page');
                Route::put('/pages/{page}/media/{media}', [PageMediaController::class, 'update'])->whereNumber(['page', 'media']);
                Route::post('/pages/{page}/media/{media}/main', [PageMediaController::class, 'setMain'])->whereNumber(['page', 'media']);
                Route::delete('/pages/{page}/media/{media}', [PageMediaController::class, 'destroy'])->whereNumber(['page', 'media']);

                Route::get('/gift-cards', [GiftCardController::class, 'index']);
                Route::post('/gift-cards', [GiftCardController::class, 'store']);
                Route::get('/gift-cards/{giftCard}', [GiftCardController::class, 'show'])->whereNumber('giftCard');
                Route::put('/gift-cards/{giftCard}/status', [GiftCardController::class, 'updateStatus'])->whereNumber('giftCard');
                Route::post('/gift-cards/{giftCard}/resend', [GiftCardController::class, 'resend'])->whereNumber('giftCard');

                Route::get('/subscribers', [NewsletterSubscriberController::class, 'index']);
                Route::get('/subscribers/export', [NewsletterSubscriberController::class, 'export']);
                Route::delete('/subscribers/{subscriber}', [NewsletterSubscriberController::class, 'destroy'])->whereNumber('subscriber');

                Route::get('/legal', [\App\Http\Controllers\Manager\LegalController::class, 'show']);
                Route::put('/legal', [\App\Http\Controllers\Manager\LegalController::class, 'update']);

                Route::get('/claims', [\App\Http\Controllers\Manager\ClaimController::class, 'index']);
                Route::get('/claims/summary', [\App\Http\Controllers\Manager\ClaimController::class, 'summary']);
                Route::get('/claims/{claim}', [\App\Http\Controllers\Manager\ClaimController::class, 'show'])->whereNumber('claim');
                Route::get('/claims/{claim}/contract', [\App\Http\Controllers\Manager\ClaimController::class, 'contract'])->whereNumber('claim');
                Route::post('/claims/{claim}/retry-refund', [\App\Http\Controllers\Manager\ClaimController::class, 'retryRefund'])->whereNumber('claim');
                Route::post('/claims/{claim}/confirm-refund', [\App\Http\Controllers\Manager\ClaimController::class, 'confirmRefund'])->whereNumber('claim');
                Route::post('/claims/{claim}/status', [\App\Http\Controllers\Manager\ClaimController::class, 'updateStatus'])->whereNumber('claim');
                Route::post('/claims/{claim}/official', [\App\Http\Controllers\Manager\ClaimController::class, 'markOfficial'])->whereNumber('claim');
                Route::post('/claims/{claim}/resend-receipt', [\App\Http\Controllers\Manager\ClaimController::class, 'resendReceipt'])->whereNumber('claim');
                Route::post('/claims/{claim}/resend-confirmation', [\App\Http\Controllers\Manager\ClaimController::class, 'resendConfirmation'])->whereNumber('claim');

                Route::get('/settings', [SettingsController::class, 'show']);
                Route::put('/settings', [SettingsController::class, 'update']);
                Route::post('/settings/preview-link', [SettingsController::class, 'previewLink']);
                Route::post('/settings/preview-link/reset', [SettingsController::class, 'resetPreviewLinks']);
                Route::get('/settings/contacts', [SettingsController::class, 'contacts']);
                Route::put('/settings/contacts', [SettingsController::class, 'updateContacts']);
                Route::get('/settings/footer-menu', [SettingsController::class, 'footerMenu']);
                Route::put('/settings/footer-menu', [SettingsController::class, 'updateFooterMenu']);
                Route::get('/categories', [CategoryController::class, 'index']);
                Route::post('/categories', [CategoryController::class, 'store']);
                Route::put('/categories/reorder', [CategoryController::class, 'reorder']);
                Route::put('/categories/{category}', [CategoryController::class, 'update'])->whereNumber('category');
                Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->whereNumber('category');
                Route::post('/categories/{category}/photo', [CategoryController::class, 'storePhoto'])->whereNumber('category');
                Route::delete('/categories/{category}/photo', [CategoryController::class, 'destroyPhoto'])->whereNumber('category');
                Route::get('/collections', [CollectionController::class, 'index']);
                Route::post('/collections', [CollectionController::class, 'store']);
                Route::put('/collections/{collection}', [CollectionController::class, 'update'])->whereNumber('collection');
                Route::delete('/collections/{collection}', [CollectionController::class, 'destroy'])->whereNumber('collection');

                Route::get('/shops', [ShopController::class, 'index']);
                Route::post('/shops', [ShopController::class, 'store']);
                Route::get('/shops/{shop}', [ShopController::class, 'show'])->whereNumber('shop');
                Route::put('/shops/{shop}', [ShopController::class, 'update'])->whereNumber('shop');
                Route::delete('/shops/{shop}', [ShopController::class, 'destroy'])->whereNumber('shop');

                Route::get('/shops/{shop}/media', [ShopMediaController::class, 'index'])->whereNumber('shop');
                Route::post('/shops/{shop}/media', [ShopMediaController::class, 'store'])->whereNumber('shop');
                Route::put('/shops/{shop}/media/reorder', [ShopMediaController::class, 'reorder'])->whereNumber('shop');
                Route::put('/shops/{shop}/media/{media}', [ShopMediaController::class, 'update'])->whereNumber(['shop', 'media']);
                Route::post('/shops/{shop}/media/{media}/main', [ShopMediaController::class, 'setMain'])->whereNumber(['shop', 'media']);
                Route::delete('/shops/{shop}/media/{media}', [ShopMediaController::class, 'destroy'])->whereNumber(['shop', 'media']);
            });
        });

        Route::get('/{any?}', SpaController::class)
            ->where('any', '.*')
            ->name('manager');
    });
