<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DepositStatus;
use App\Enums\RedemptionStatus;
use App\Http\Controllers\Controller;
use App\Models\Deposit;
use App\Models\Partner;
use App\Models\Redemption;
use App\Models\User;
use App\Models\WasteCategory;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Show the platform overview for administrators.
     */
    public function __invoke(Request $request): View
    {
        $residentCount = User::query()->where('role', 'user')->count();
        $partnerCount = Partner::query()->active()->count();
        $categoryCount = WasteCategory::query()->active()->count();

        $verifiedDeposits = Deposit::query()
            ->whereIn('status', [DepositStatus::Verified, DepositStatus::Completed]);

        return view('admin.dashboard', [
            'residentCount' => $residentCount,
            'partnerCount' => $partnerCount,
            'categoryCount' => $categoryCount,
            'depositCount' => Deposit::query()->count(),
            'totalWeight' => (clone $verifiedDeposits)->sum('total_actual_weight'),
            'totalPoints' => (clone $verifiedDeposits)->sum('total_points'),
            'pendingRedemptions' => Redemption::query()->where('status', RedemptionStatus::Pending)->count(),
            'recentDeposits' => Deposit::query()
                ->with(['user', 'partner'])
                ->latest()
                ->limit(5)
                ->get(),
        ]);
    }
}
