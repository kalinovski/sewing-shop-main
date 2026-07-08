<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class FreePatternsController extends Controller
{
    public function index(): View
    {
        return view('free-patterns.index', [
            'activeNav' => 'free',
            'heroImage' => asset('images/placeholder-product.png'),
        ]);
    }
}
