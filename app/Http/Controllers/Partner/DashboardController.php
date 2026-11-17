<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\Deposit;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Show the partner dashboard.
     */
    public function __invoke(Request $request): View
    {
        $partner = $request->user()->partner()->with('wasteCategories')->first();

        if ($partner === null) {
            return view('partner.dashboard', [
                'partner' => null,
                'openCount' => 0,
                'todayCount' => 0,
                'recentDeposits' => collect(),
            ]);
        }

        $baseQuery = Deposit::query()->forPartner($partner);

        $openCount = (clone $baseQuery)->open()->count();
        $todayCount = (clone $baseQuery)->whereDate('scheduled_at', today())->count();

        $recentDeposits = $baseQuery
            ->with(['user', 'items.category'])
            ->latest()
            ->limit(5)
            ->get();

        return view('partner.dashboard', [
            'partner' => $partner,
            'openCount' => $openCount,
            'todayCount' => $todayCount,
            'recentDeposits' => $recentDeposits,
        ]);
    }
}
