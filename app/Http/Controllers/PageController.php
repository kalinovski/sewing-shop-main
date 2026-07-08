<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class PageController extends Controller
{
    public function show(string $code): View
    {
        $view = "pages.{$code}";

        if (! view()->exists($view)) {
            abort(404);
        }

        return view($view, [
            'activeNav' => match ($code) {
                'about' => 'about',
                'contact' => null,
                'commercial-license' => null,
                default => null,
            },
            'heroImage' => asset('images/placeholder-product.png'),
        ]);
    }
}
