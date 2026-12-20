<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Manager\Concerns\SyncsContentRelations;
use App\Http\Requests\Manager\PageRequest;
use App\Http\Resources\Manager\PageResource;
use App\Models\Page;
use App\Models\Tag;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PageController extends Controller
{
    use SyncsContentRelations;

    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(50, max(1, (int) $request->integer('per_page', 12)));

        $query = Page::query()
            ->with(['tags', 'media', 'externalLinks'])
            ->withCount('media')
            ->orderBy('sort_order')
            ->orderByDesc('updated_at');

        if ($search = trim($request->string('q')->toString())) {
            $query->where(function ($builder) use ($search) {
                $builder->where('title', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('excerpt', 'like', "%{$search}%");
            });
        }

        if ($request->filled('is_published')) {
            $query->where('is_published', $request->boolean('is_published'));
        }

        if ($request->filled('tag')) {
            $tag = $request->string('tag')->toString();
            $query->whereHas('tags', function ($builder) use ($tag) {
                if (is_numeric($tag)) {
                    $builder->where('tags.id', (int) $tag);
                } else {
                    $builder->where('tags.code', $tag);
                }
            });
        }

        return PageResource::collection($query->paginate($perPage)->withQueryString());
    }

    public function show(int $page): PageResource
    {
        $model = Page::query()
            ->with(['tags', 'media', 'externalLinks'])
            ->findOrFail($page);

        return new PageResource($model);
    }

    public function store(PageRequest $request): JsonResponse
    {
        $page = new Page;
        $this->fillPage($page, $request);
        $page->save();

        $this->syncRelations($page, $request);
        $page->load(['tags', 'media', 'externalLinks']);

        return (new PageResource($page))
            ->response()
            ->setStatusCode(201);
    }

    public function update(PageRequest $request, int $page): PageResource
    {
        $model = Page::query()->findOrFail($page);

        $this->fillPage($model, $request);
        $model->save();

        $this->syncRelations($model, $request);
        $model->load(['tags', 'media', 'externalLinks']);

        return new PageResource($model);
    }

    public function destroy(int $page): JsonResponse
    {
        $model = Page::query()->findOrFail($page);
        if ($model->isSitePage()) {
            return response()->json(['message' => 'Это страница сайта, её нельзя удалить — только скрыть.'], 422);
        }
        $model->delete();

        return response()->json([
            'message' => 'Страница удалена.',
        ]);
    }

    public function meta(): JsonResponse
    {
        $tags = Tag::query()
            ->orderBy('name')
            ->get(['id', 'code', 'name']);

        return response()->json([
            'tags' => $tags,
        ]);
    }

    private function fillPage(Page $page, PageRequest $request): void
    {
        $data = $request->validated();

        // A storefront page keeps its address and template: links on the site point to them.
        $sitePage = $page->exists && $page->isSitePage();

        $page->fill([
            'code' => $sitePage ? $page->code : $data['code'],
            'title' => $data['title'],
            'excerpt' => $data['excerpt'] ?? null,
            'body' => $data['body'] ?? null,
            'template' => $sitePage ? $page->template : ($data['template'] ?? 'default'),
            'sort_order' => $data['sort_order'] ?? 0,
            'is_published' => $data['is_published'] ?? false,
            'meta_title' => $data['meta_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
        ]);
    }

    private function syncRelations(Page $page, PageRequest $request): void
    {
        $this->syncTags($page, $request->validated('tag_names') ?? []);
        $this->syncVideoLinks($page, $request->validated('video_urls') ?? []);
    }
}
