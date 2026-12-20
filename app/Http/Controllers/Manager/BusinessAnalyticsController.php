<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\Shop;
use App\Services\Analytics\BusinessAnalytics;
use App\Services\Analytics\EtsyCsvImporter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Business analytics page: everything that can be computed from the Etsy order and payout e-mails. */
class BusinessAnalyticsController extends Controller
{
    /** Days; 0 = all time. */
    private const WINDOWS = [7, 28, 90, 365, 0];

    public function show(Request $request): JsonResponse
    {
        $days = (int) $request->input('days', 28);
        $days = in_array($days, self::WINDOWS, true) ? $days : 28;
        $shopId = $request->filled('shop_id') ? (int) $request->input('shop_id') : null;

        $report = (new BusinessAnalytics($shopId))->report($days);

        $shops = Shop::query()
            ->whereIn('id', \App\Models\EtsyOrder::query()->whereNotNull('shop_id')->distinct()->pluck('shop_id'))
            ->orderBy('id')
            ->get(['id', 'name', 'color']);

        return response()->json([...$report, 'shop_id' => $shopId, 'shops' => $shops, 'windows' => self::WINDOWS]);
    }

    /** Upload of Etsy CSV files (monthly statements, sold orders); each file is recognised on its own. */
    public function import(Request $request, EtsyCsvImporter $importer): JsonResponse
    {
        $request->validate([
            'files' => ['required', 'array', 'max:24'],
            'files.*' => ['file', 'max:20480'],
        ], ['files.required' => 'Выберите CSV-файлы.']);

        $results = [];
        foreach ($request->file('files') as $file) {
            $name = $file->getClientOriginalName();
            try {
                $results[] = ['file' => $name, 'ok' => true, ...$importer->import($file->getRealPath(), $name)];
            } catch (\Throwable $e) {
                $results[] = ['file' => $name, 'ok' => false, 'summary' => $e->getMessage()];
            }
        }

        return response()->json(['results' => $results]);
    }
}
