<?php

namespace App\Http\Controllers;

use App\Enums\DepositStatus;
use App\Models\WasteCategory;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Show the resident dashboard.
     */
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        $draftCount = $user->wasteItems()->draft()->count();
        $depositCount = $user->deposits()->count();
        $lifetimePoints = $user->pointLedgers()->sum('amount');

        $recentDeposits = $user->deposits()
            ->with(['partner', 'items.category'])
            ->latest()
            ->limit(5)
            ->get();

        $categories = WasteCategory::query()
            ->active()
            ->recyclable()
            ->orderByDesc('points_per_kg')
            ->limit(4)
            ->get();

        $completedWeight = $user->deposits()
            ->whereIn('status', [DepositStatus::Verified, DepositStatus::Completed])
            ->sum('total_actual_weight');

        return view('dashboard', [
            'user' => $user,
            'draftCount' => $draftCount,
            'depositCount' => $depositCount,
            'lifetimePoints' => $lifetimePoints,
            'recentDeposits' => $recentDeposits,
            'categories' => $categories,
            'completedWeight' => $completedWeight,
        ]);
    }
}
