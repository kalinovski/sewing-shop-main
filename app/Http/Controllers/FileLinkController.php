<?php

namespace App\Http\Controllers;

use App\Models\AssetShare;
use App\Models\ProductAsset;
use App\Services\Assets\AssetShares;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Temporary download link for a buyer (made in the product form → PDF → share).
 * The page itself spends nothing, so link previews in chats do not eat downloads;
 * only the Download button counts.
 */
class FileLinkController extends Controller
{
    public function show(Request $request, string $code): Response
    {
        $share = $this->find($request, $code);
        $problem = $this->problem($share);

        return response()->view('file-links.show', [
            'share' => $share,
            'problem' => $problem,
            'files' => $share && ! $problem ? $share->assets() : collect(),
        ], $problem ? ($share ? 410 : 404) : 200)->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function download(Request $request, string $code, AssetShares $shares): StreamedResponse|RedirectResponse
    {
        $back = route('file-link.show', ['code' => $code, 'key' => (string) $request->query('key')]);

        // A HEAD request (link checkers) gets nothing and costs nothing.
        if ($request->isMethod('HEAD')) {
            return redirect($back);
        }

        $share = $this->find($request, $code);

        if ($this->problem($share) || ! $shares->claim($share)) {
            return redirect($back);
        }

        $disk = Storage::disk(ProductAsset::DISK);
        $path = $share->zip_path ?? $share->assets()->first()?->path;

        if (! $path || ! $disk->exists($path)) {
            // Not the buyer's fault: give the download back.
            $share->decrement('downloads');

            return redirect($back);
        }

        return $disk->download($path, $share->file_name, [
            'Content-Type' => $share->zip_path ? 'application/zip' : 'application/pdf',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }

    /** The link by its key, only under its own words in the address. */
    private function find(Request $request, string $code): ?AssetShare
    {
        $key = $request->query('key');
        if (! is_string($key) || ! preg_match('/^[a-z0-9]{16,40}$/i', $key)) {
            return null;
        }

        return AssetShare::query()
            ->with('product:id,name,code')
            ->where('token', $key)
            ->where('slug', $code)
            ->first();
    }

    /** Why the link does not work, in words for the buyer; null when it works. */
    private function problem(?AssetShare $share): ?string
    {
        return match (true) {
            ! $share => __('This download link is not valid. Please check that it was copied in full.'),
            $share->isExpired() => __('This download link expired on :date.', ['date' => $share->expires_at->translatedFormat('j F Y')]),
            $share->isUsedUp() => $share->max_downloads === 1
                ? __('This download link has already been used :count time, the most it allows.', ['count' => $share->max_downloads])
                : __('This download link has already been used :count times, the most it allows.', ['count' => $share->max_downloads]),
            ! $share->zip_path && count($share->asset_ids ?? []) > 1,
            $share->assets()->count() !== count($share->asset_ids ?? []) => __('The files behind this link are no longer available.'),
            default => null,
        };
    }
}
