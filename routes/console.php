<?php

use App\Models\Order;
use App\Payments\OrderPayments;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Orders left on the payment page: close them so gift card money held for them goes back.
Artisan::command('orders:release-stale {--minutes=60}', function () {
    $stale = Order::query()
        ->where('status', Order::PENDING)
        ->where('created_at', '<', now()->subMinutes((int) $this->option('minutes')))
        ->get();

    $stale->each(fn (Order $order) => OrderPayments::cancel($order));
    $this->info("Closed {$stale->count()} unpaid order(s).");
})->purpose('Cancel unpaid orders and return gift card balances held for them');

Schedule::command('orders:release-stale')->everyFifteenMinutes()->withoutOverlapping();

// Покупатели: relink every order and recount the totals (refunds, CSV countries, anything missed).
Schedule::command('customers:sync')->dailyAt('04:30')->withoutOverlapping();

// Zips made for temporary download links (product form → PDF → share): removed once the link stops working.
Artisan::command('file-links:prune', function (App\Services\Assets\AssetShares $shares) {
    $this->info('Removed '.$shares->prune().' zip file(s) of expired or used-up download links.');
})->purpose('Delete zips of download links that expired or are used up');

Schedule::command('file-links:prune')->hourly()->withoutOverlapping();

// Storefront languages: new and changed product/blog texts get machine-translated within 15 minutes.
Schedule::command('translations:sync')->everyFifteenMinutes()->withoutOverlapping(60)->runInBackground();
