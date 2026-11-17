<?php

namespace App\Http\Controllers;

use App\Models\Partner;
use Illuminate\View\View;

class PartnerDirectoryController extends Controller
{
    /**
     * Show the public list of active drop-off partners.
     */
    public function index(): View
    {
        $partners = Partner::query()
            ->active()
            ->with('wasteCategories')
            ->orderBy('location_name')
            ->get();

        return view('partners.index', [
            'partners' => $partners,
        ]);
    }
}
