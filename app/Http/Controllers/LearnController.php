<?php

namespace App\Http\Controllers;

use App\Models\Page;
use Illuminate\View\View;

class LearnController extends Controller
{
    public function index(): View
    {
        $page = Page::query()->where('code', 'learn')->first();
        abort_if($page && ! $page->is_published, 404);

        if ($page?->hasBlocks()) {
            return view('pages.blocks', ['page' => $page, 'blocks' => $page->blocks, 'activeNav' => 'learn']);
        }

        if ($page?->hasBody()) {
            return view('pages.default', ['page' => $page, 'activeNav' => 'learn']);
        }

        return view('learn.index', [
            'page' => $page,
            'activeNav' => 'learn',
            'lessons' => config('home.lessons'),
        ]);
    }
}
