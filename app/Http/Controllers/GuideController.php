<?php

namespace App\Http\Controllers;

use App\Models\WasteCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GuideController extends Controller
{
    /**
     * Show the public sorting guide.
     */
    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();

        $categories = WasteCategory::query()
            ->active()
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhere('examples', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->get();

        return view('guide.index', [
            'categories' => $categories,
            'search' => $search,
        ]);
    }

    /**
     * Show the sorting guide for a single category.
     */
    public function show(WasteCategory $category): View
    {
        abort_unless($category->is_active, 404);

        $related = WasteCategory::query()
            ->active()
            ->whereKeyNot($category->getKey())
            ->orderBy('name')
            ->limit(3)
            ->get();

        return view('guide.show', [
            'category' => $category,
            'related' => $related,
        ]);
    }
}
