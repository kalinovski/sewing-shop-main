<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Manager\Concerns\SyncsContentRelations;
use App\Http\Requests\Manager\BlogPostRequest;
use App\Http\Resources\Manager\BlogPostResource;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\Tag;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class BlogPostController extends Controller
{
    use SyncsContentRelations;

    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(50, max(1, (int) $request->integer('per_page', 12)));

        $query = BlogPost::query()
            ->with(['category', 'tags', 'media', 'externalLinks'])
            ->withCount('media')
            ->orderByDesc('updated_at');

        if ($search = trim($request->string('q')->toString())) {
            $query->where(function ($builder) use ($search) {
                $builder->where('title', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('excerpt', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category')) {
            $category = $request->string('category')->toString();
            $query->whereHas('category', function ($builder) use ($category) {
                if (is_numeric($category)) {
                    $builder->where('blog_categories.id', (int) $category);
                } else {
                    $builder->where('blog_categories.code', $category);
                }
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

        return BlogPostResource::collection($query->paginate($perPage)->withQueryString());
    }

    public function show(int $blogPost): BlogPostResource
    {
        $model = BlogPost::query()
            ->with(['category', 'tags', 'media', 'externalLinks'])
            ->findOrFail($blogPost);

        return new BlogPostResource($model);
    }

    public function store(BlogPostRequest $request): JsonResponse
    {
        $post = new BlogPost;
        $this->fillPost($post, $request);
        $post->author_id = $request->user()?->id;
        $post->save();

        $this->syncRelations($post, $request);
        $post->load(['category', 'tags', 'media', 'externalLinks']);

        return (new BlogPostResource($post))
            ->response()
            ->setStatusCode(201);
    }

    public function update(BlogPostRequest $request, int $blogPost): BlogPostResource
    {
        $model = BlogPost::query()->findOrFail($blogPost);

        $this->fillPost($model, $request);
        $model->save();

        $this->syncRelations($model, $request);
        $model->load(['category', 'tags', 'media', 'externalLinks']);

        return new BlogPostResource($model);
    }

    public function destroy(int $blogPost): JsonResponse
    {
        $model = BlogPost::query()->findOrFail($blogPost);
        $model->delete();

        return response()->json([
            'message' => 'Пост удалён.',
        ]);
    }

    public function meta(): JsonResponse
    {
        $categories = BlogCategory::query()
            ->orderBy('sort_order')
            ->get(['id', 'code', 'name']);

        $tags = Tag::query()
            ->orderBy('name')
            ->get(['id', 'code', 'name']);

        return response()->json([
            'categories' => $categories,
            'tags' => $tags,
        ]);
    }

    private function fillPost(BlogPost $post, BlogPostRequest $request): void
    {
        $data = $request->validated();

        $post->fill([
            'code' => $data['code'],
            'title' => $data['title'],
            'excerpt' => $data['excerpt'] ?? null,
            'body' => $data['body'] ?? null,
            'blog_category_id' => $data['blog_category_id'] ?? null,
            'read_time_minutes' => $data['read_time_minutes'] ?? null,
            'is_published' => $data['is_published'] ?? false,
            'meta_title' => $data['meta_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
            'published_at' => ($data['is_published'] ?? false)
                ? ($post->published_at ?? now())
                : null,
        ]);
    }

    private function syncRelations(BlogPost $post, BlogPostRequest $request): void
    {
        $this->syncTags($post, $request->validated('tag_names') ?? []);
        $this->syncVideoLinks($post, $request->validated('video_urls') ?? []);
    }
}
