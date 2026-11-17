<?php

namespace App\Http\Controllers;

use App\Models\WasteCategory;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Show the public landing page.
     */
    public function __invoke(): View
    {
        return view('welcome', [
            'categories' => WasteCategory::query()
                ->active()
                ->recyclable()
                ->orderByDesc('points_per_kg')
                ->limit(6)
                ->get(),
        ]);
    }
}
