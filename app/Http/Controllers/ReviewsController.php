<?php

namespace App\Http\Controllers;

use App\Models\Review;
use App\Models\ReviewAggregate;
use Illuminate\View\View;

class ReviewsController extends Controller
{
    public function index(): View
    {
        $reviews = Review::query()
            ->where('is_published', true)
            ->orderBy('sort_order')
            ->get();

        $reviewAggregate = ReviewAggregate::query()
            ->where('source', 'etsy')
            ->first();

        return view('reviews.index', [
            'activeNav' => 'reviews',
            'reviews' => $reviews,
            'reviewAggregate' => $reviewAggregate,
        ]);
    }
}
