<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\SiteSetting;
use App\Support\PageBlocks;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Block editor of a page: save the blocks, and render a preview exactly as the site does. */
class PageBlocksController extends Controller
{
    public function update(Request $request, Page $page): JsonResponse
    {
        $request->validate(['blocks' => ['present', 'array', 'max:'.PageBlocks::MAX_BLOCKS]]);

        $blocks = PageBlocks::sanitize($request->input('blocks', []), $page);
        $page->blocks = $blocks ?: null;
        $page->save();

        return response()->json([
            'message' => 'Блоки сохранены.',
            'blocks' => $blocks,
        ]);
    }

    public function preview(Request $request, Page $page): JsonResponse
    {
        $request->validate(['blocks' => ['present', 'array', 'max:'.PageBlocks::MAX_BLOCKS]]);

        $blocks = PageBlocks::sanitize($request->input('blocks', []), $page);

        $html = view('pages.blocks', [
            'page' => $page,
            'blocks' => $blocks,
            'preview' => true,
            'activeNav' => null,
        ])->render();

        return response()->json(['html' => $html]);
    }

    /** What the editor needs besides the blocks: contacts from the settings (shown in blocks). */
    public function context(): JsonResponse
    {
        return response()->json([
            'contacts' => SiteSetting::contacts(),
            'social_networks' => SiteSetting::SOCIAL_NETWORKS,
        ]);
    }
}
