<?php

namespace App\Http\Controllers;

use App\Services\Legal\LegalData;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Terms and Conditions and Privacy Policy: /terms, /ru/terms, /kk/terms (and /privacy …).
 * The document language comes only from the address; the rest of the page (header, footer, cart)
 * stays in the storefront language, so /de/ru/terms is German shop chrome around the Russian text.
 */
class LegalController extends Controller
{
    public function terms(Request $request, ?string $legal = null): View
    {
        return $this->show($request, 'terms', $legal ?? 'en');
    }

    public function privacy(Request $request, ?string $legal = null): View
    {
        return $this->show($request, 'privacy', $legal ?? 'en');
    }

    private function show(Request $request, string $document, string $legal): View
    {
        $preview = ! LegalData::ready();
        // The site goes online only once the seller details are complete; until then the draft is open
        // (missing values are marked) so it can be reviewed. Checkout stays closed while it is a draft.

        return view('legal.show', [
            'activeNav' => null,
            'document' => $document,
            'legal' => $legal,
            'doc' => LegalData::document($document, $legal),
            'preview' => $preview,
        ]);
    }

    /** Address of a document in a language, keeping the storefront prefix (/de/ru/terms). */
    public static function url(string $document, string $legal = 'en', ?string $anchor = null): string
    {
        $name = $legal === 'en' ? "legal.{$document}" : "legal.{$document}.lang";
        $url = $legal === 'en' ? route($name) : route($name, ['legal' => $legal]);

        return $url.($anchor ? '#'.$anchor : '');
    }
}
