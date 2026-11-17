<?php

namespace App\Http\Controllers;

use App\Models\Reward;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RewardController extends Controller
{
    /**
     * Show the reward catalog for residents.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('rewards.index', [
            'rewards' => Reward::query()->active()->orderBy('points_cost')->get(),
            'balance' => $user->point_balance,
            'recentRedemptions' => $user->redemptions()
                ->with('reward')
                ->latest()
                ->limit(5)
                ->get(),
        ]);
    }
}
