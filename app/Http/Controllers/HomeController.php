<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use App\Models\Product;
use App\Models\Review;
use App\Models\ReviewAggregate;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $featuredProducts = Product::query()
            ->shop()
            ->with(['category', 'media'])
            ->orderBy('sort_order')
            ->limit(4)
            ->get();

        $reviews = Review::query()
            ->where('is_published', true)
            ->where('is_featured', true)
            ->orderBy('sort_order')
            ->limit(3)
            ->get();

        $blogPosts = BlogPost::query()
            ->published()
            ->with(['category', 'media'])
            ->orderByDesc('published_at')
            ->limit(3)
            ->get();

        $reviewAggregate = ReviewAggregate::query()
            ->where('source', 'etsy')
            ->first();

        return view('home', [
            'activeNav' => null,
            'featuredProducts' => $featuredProducts,
            'blogPosts' => $blogPosts,
            'reviews' => $reviews,
            'reviewAggregate' => $reviewAggregate,
            'heroImage' => asset('images/placeholder-product.png'),
        ]);
    }
}
