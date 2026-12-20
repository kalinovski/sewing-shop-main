<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class SpaController extends Controller
{
    public function __invoke(): View
    {
        return view('manager');
    }
}
