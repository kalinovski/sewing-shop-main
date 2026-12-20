<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\TestPaymentController;
use App\Http\Controllers\FreePatternsController;
use App\Http\Controllers\GiftCardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LearnController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ReviewsController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\FileLinkController;
use App\Models\Shop;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

/*
| One storefront for visitors. Products still belong to a shop (shop_id) in the
| database and in the manager, but nothing on the public site is split by shop.
*/

Route::get('/', HomeController::class)->name('home');
// 12-hour link from the manager (Настройки → Продажа на сайте) to see the site while it is closed.
Route::get('/site-preview', \App\Http\Controllers\SitePreviewController::class)->middleware(['signed:relative', 'throttle:30,1'])->name('site.preview');
Route::get('/sitemap.xml', \App\Http\Controllers\SitemapController::class)->name('sitemap');

Route::prefix('shop')->name('shop.')->controller(ShopController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/more', 'loadMore')->name('more');
    Route::get('/cards', 'cards')->name('cards');
    Route::get('/{code}', 'show')->name('show');
});

Route::get('/collections/{category:code}', [ShopController::class, 'category'])->name('shop.category');
Route::get('/collection/{collection:code}', [ShopController::class, 'collection'])->name('shop.collection');
Route::prefix('search')->name('search')->controller(SearchController::class)->group(function () {
    Route::get('/', 'index');
    Route::get('/more', 'more')->name('.more');
    Route::get('/suggest', 'suggest')->middleware('throttle:120,1')->name('.suggest');
});
Route::get('/wishlist', [ShopController::class, 'wishlist'])->name('wishlist');

Route::get('/learn', [LearnController::class, 'index'])->name('learn.index');
Route::get('/free-patterns', [FreePatternsController::class, 'index'])->name('free-patterns.index');

Route::prefix('blog')->name('blog.')->controller(BlogController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/{code}', 'show')->name('show');
});

Route::get('/reviews', [ReviewsController::class, 'index'])->name('reviews.index');
Route::get('/pages/{code}', [PageController::class, 'show'])->name('pages.show');
Route::post('/contact-message', [\App\Http\Controllers\ContactMessageController::class, 'store'])->middleware('throttle:5,1')->name('contact.send');

// Terms and Privacy: English at /terms, translations at /ru/terms and /kk/terms (document language only).
Route::get('/terms', [\App\Http\Controllers\LegalController::class, 'terms'])->name('legal.terms');
Route::get('/{legal}/terms', [\App\Http\Controllers\LegalController::class, 'terms'])->where('legal', 'ru|kk')->name('legal.terms.lang');
Route::get('/privacy', [\App\Http\Controllers\LegalController::class, 'privacy'])->name('legal.privacy');

// Withdrawal from the contract / problem report (guests too).
Route::prefix('withdrawal')->name('withdrawal.')->controller(\App\Http\Controllers\WithdrawalController::class)->group(function () {
    Route::get('/', 'start')->name('start');
    Route::post('/', 'submit')->middleware(['throttle:6,1', 'bots'])->name('submit');
    Route::get('/confirm', 'confirm')->name('confirm');
    Route::post('/confirm', 'store')->middleware('throttle:6,1')->name('store');
    Route::get('/received', 'received')->name('received');
});
Route::get('/{legal}/privacy', [\App\Http\Controllers\LegalController::class, 'privacy'])->where('legal', 'ru|kk')->name('legal.privacy.lang');

// Newsletter (double opt-in)
Route::prefix('newsletter')->name('newsletter.')->controller(NewsletterController::class)->group(function () {
    Route::post('/', 'subscribe')->middleware(['throttle:6,1', 'bots'])->name('subscribe');
    Route::get('/confirm/{token}', 'confirm')->middleware('throttle:20,1')->name('confirm');
    Route::get('/unsubscribe/{token}', 'showUnsubscribe')->middleware('throttle:20,1')->name('unsubscribe');
    Route::post('/unsubscribe/{token}', 'unsubscribe')->middleware('throttle:20,1');
    Route::post('/resubscribe/{token}', 'resubscribe')->middleware('throttle:20,1')->name('resubscribe');
});

// Customer accounts
Route::middleware('guest')->controller(AuthController::class)->group(function () {
    Route::get('/login', 'showLogin')->name('login');
    Route::post('/login', 'login')->middleware('throttle:20,1');
    Route::get('/register', 'showRegister')->name('register');
    Route::post('/register', 'register')->middleware(['throttle:10,1', 'bots']);
    Route::get('/forgot-password', 'showForgot')->name('password.request');
    Route::post('/forgot-password', 'sendResetLink')->middleware(['throttle:6,1', 'bots'])->name('password.email');
    Route::get('/reset-password/{token}', 'showReset')->name('password.reset');
    Route::post('/reset-password', 'resetPassword')->name('password.update');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Email confirmation ("soft": nothing is locked until it is done, see EmailVerificationController)
Route::prefix('email')->name('verification.')->controller(EmailVerificationController::class)->group(function () {
    Route::get('/verify', 'notice')->middleware('auth')->name('notice');
    Route::get('/verify/{id}/{hash}', 'verify')->whereNumber('id')->middleware('throttle:12,1')->name('verify');
    Route::post('/verification-notification', 'resend')->middleware(['auth', 'throttle:6,1'])->name('send');
    Route::put('/verify/address', 'changeEmail')->middleware(['auth', 'throttle:6,1'])->name('change');
});

Route::middleware('auth')->prefix('account')->name('account.')->controller(AccountController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/saved', 'saved')->name('saved');
    Route::get('/settings', 'settings')->name('settings');
    Route::put('/settings/profile', 'updateProfile')->name('profile');
    Route::put('/settings/password', 'updatePassword')->name('password');
    Route::put('/settings/newsletter', 'updateNewsletter')->name('newsletter');
    Route::put('/settings/language', 'updateLanguage')->name('language');
    Route::post('/language', 'rememberLanguage')->name('language.remember');
    Route::get('/orders/{order}', 'order')->name('order');
    Route::get('/orders/{order}/items/{item}/files/{asset}', 'orderFile')->whereNumber(['item', 'asset'])->middleware('throttle:30,1')->name('order.file');
    Route::post('/orders/{order}/confirmation', 'resendConfirmation')->middleware('throttle:3,10')->name('order.resend');
    Route::get('/orders/{order}/contract', 'contract')->name('order.contract');
    Route::get('/downloads/{file}', 'download')->whereNumber('file')->name('download');
    Route::post('/wishlist/sync', 'syncWishlist')->name('wishlist.sync');
    Route::post('/wishlist/{product:id}', 'toggleWishlist')->whereNumber('product')->name('wishlist.toggle');
});

// Cart and checkout
Route::middleware('sales')->prefix('cart')->name('cart.')->controller(CartController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/panel', 'panel')->name('panel');
    Route::post('/{product:id}', 'add')->whereNumber('product')->name('add');
    Route::delete('/{product}', 'remove')->whereNumber('product')->name('remove');
});

// Gift cards (only while sales on the site are on)
Route::middleware('sales')->prefix('gift-cards')->name('gift-cards.')->controller(GiftCardController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/sign-in', 'signIn')->name('sign-in');
    Route::post('/', 'buy')->middleware(['auth', 'throttle:10,1'])->name('buy');
    Route::post('/balance', 'balance')->middleware('throttle:10,1')->name('balance');
});
Route::middleware('sales')->prefix('cart/gift-card')->name('cart.gift-card.')->controller(GiftCardController::class)->group(function () {
    Route::post('/', 'apply')->middleware('throttle:10,1')->name('apply');
    Route::delete('/', 'remove')->name('remove');
});

Route::middleware(['sales', 'auth'])->group(function () {
    Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
    Route::post('/checkout', [CheckoutController::class, 'place'])->middleware('throttle:10,1')->name('checkout.place');

    Route::get('/pay/test/{order}', [TestPaymentController::class, 'show'])->name('payments.test.show');
    Route::post('/pay/test/{order}', [TestPaymentController::class, 'pay'])->name('payments.test.pay');
    Route::post('/pay/test/{order}/cancel', [TestPaymentController::class, 'cancel'])->name('payments.test.cancel');
});

// Temporary download links to pattern PDFs, made in the manager for buyers who cannot download from Etsy.
// Looks like the shop's own address: /download/almond-mini-pouch?key=… (first words of the product name)
Route::get('/download/{code}', [FileLinkController::class, 'show'])->where('code', '[a-z0-9-]+')->middleware('throttle:60,1')->name('file-link.show');
Route::get('/download/{code}/file', [FileLinkController::class, 'download'])->where('code', '[a-z0-9-]+')->middleware('throttle:20,1')->name('file-link.download');

// Legacy per-shop URLs (/bss/shop/..., /mint/blog/...) → the single storefront.
$legacyShopCodes = rescue(
    fn () => Schema::hasTable('shops') ? Shop::query()->pluck('code')->all() : [],
    [],
    false,
);

if ($legacyShopCodes !== []) {
    Route::get('/{legacyShop}/{path?}', fn (string $legacyShop, ?string $path = null) => redirect('/'.($path ?? ''), 301))
        ->where('legacyShop', implode('|', array_map(fn ($c) => preg_quote($c, '#'), $legacyShopCodes)))
        ->where('path', '.*');
}

Route::get('/choose-shop/{any}', fn () => redirect('/', 301))->where('any', '.*');
