<?php

namespace App\Http\Controllers;

use App\Models\FaqSection;
use App\Models\Page;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PageController extends Controller
{
    public function show(string $code): View|RedirectResponse
    {
        if ($code === 'learn') {
            return redirect()->route('learn.index', status: 301);
        }

        $page = Page::query()->where('code', $code)->first();
        $view = Page::SITE_PAGES[$code] ?? null;

        // Hidden in the admin, or neither a record nor a template: no page.
        if (($page && ! $page->is_published) || (! $page && ! $view)) {
            abort(404);
        }

        // Built with the block editor: blocks win over text and template.
        if ($page?->hasBlocks()) {
            return view('pages.blocks', [
                'page' => $page,
                'blocks' => $page->blocks,
                'activeNav' => $code === 'about' ? 'about' : null,
            ]);
        }

        // Text written in the admin replaces the design template.
        if ($page && ($page->hasBody() || ! $view)) {
            return view('pages.default', [
                'page' => $page,
                'activeNav' => $code === 'about' ? 'about' : null,
            ]);
        }

        $extra = [];
        if ($code === 'faq') {
            // Published sections with their published questions; empty sections are left out.
            $extra['faqSections'] = FaqSection::query()->published()->ordered()
                ->with(['items' => fn ($q) => $q->published()->ordered()])
                ->get()
                ->filter(fn ($section) => $section->items->isNotEmpty())
                ->values();
        }

        return view($view, $extra + [
            'page' => $page,
            'activeNav' => $code === 'about' ? 'about' : null,
            'heroImage' => asset('images/placeholder-product.png'),
        ]);
    }
}
