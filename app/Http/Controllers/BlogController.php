<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BlogController extends Controller
{
    private const FEATURED_CODE = 'how-to-sew-first-zip-pouch';

    public function index(Request $request): View
    {
        $activeCategory = $request->query('category', 'all');

        $featuredPost = BlogPost::query()
            ->published()
            ->with(['category', 'media'])
            ->where('code', self::FEATURED_CODE)
            ->first();

        $postsQuery = BlogPost::query()
            ->published()
            ->with(['category', 'media'])
            ->where('code', '!=', self::FEATURED_CODE)
            ->orderByDesc('published_at');

        if ($activeCategory !== 'all') {
            $postsQuery->whereHas('category', fn ($q) => $q->where('code', $activeCategory));
        }

        return view('blog.index', [
            'activeNav' => 'blog',
            'featuredPost' => $featuredPost,
            'posts' => $postsQuery->get(),
            'activeCategory' => $activeCategory,
        ]);
    }

    public function show(string $code): View
    {
        $post = BlogPost::query()
            ->published()
            ->with(['category', 'media'])
            ->where('code', $code)
            ->firstOrFail();

        $extra = config("pages.blog_posts.{$code}", []);
        $relatedProduct = null;

        if (!empty($extra['related_product'])) {
            $relatedProduct = Product::query()
                ->shop()
                ->forShop()
                ->where('code', $extra['related_product'])
                ->first();
        }

        $relatedPosts = BlogPost::query()
            ->published()
            ->with(['category', 'media'])
            ->where('id', '!=', $post->id)
            ->when($post->blog_category_id, fn ($q) => $q->where('blog_category_id', $post->blog_category_id))
            ->orderByDesc('published_at')
            ->limit(3)
            ->get();

        return view('blog.show', [
            'activeNav' => 'blog',
            'post' => $post,
            'relatedProduct' => $relatedProduct,
            'relatedPosts' => $relatedPosts,
        ]);
    }
}
