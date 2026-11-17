<?php

namespace App\Http\Controllers;

use App\Enums\RedemptionStatus;
use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\Redemption;
use App\Models\Reward;
use App\Models\User;
use App\Notifications\InAppNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use LogicException;

class RedemptionController extends Controller
{
    /**
     * Show the resident's redemption history.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('redemptions.index', [
            'redemptions' => $user->redemptions()
                ->with('reward')
                ->latest()
                ->paginate(10),
            'balance' => $user->point_balance,
            'totalCount' => $user->redemptions()->count(),
            'totalPoints' => (int) $user->redemptions()
                ->where('status', '!=', RedemptionStatus::Cancelled)
                ->sum('points_spent'),
        ]);
    }

    /**
     * Redeem a reward with the resident's points.
     */
    public function store(Request $request, Reward $reward): RedirectResponse
    {
        try {
            $redemption = Redemption::redeem($request->user(), $reward);
        } catch (LogicException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        $redemption->load('reward');

        ActivityLog::record('redemption.created', $redemption, [
            'reward_id' => $redemption->reward_id,
            'points_spent' => $redemption->points_spent,
        ], $request->user());

        $admins = User::query()->where('role', UserRole::Admin)->get();

        foreach ($admins as $admin) {
            $admin->notify(new InAppNotification(
                title: 'Penukaran reward baru',
                message: "{$request->user()->name} menukar {$redemption->reward->name} ({$redemption->points_spent} poin).",
                url: route('admin.redemptions.index'),
                status: 'pending',
            ));
        }

        return redirect()
            ->route('redemptions.index')
            ->with('status', "Penukaran {$redemption->reward->name} berhasil diajukan. Poin sudah dipotong dan menunggu diproses admin.");
    }

    /**
     * Cancel a pending redemption and refund the points.
     */
    public function cancel(Request $request, Redemption $redemption): RedirectResponse
    {
        Gate::authorize('cancel', $redemption);

        $redemption->load('reward');

        try {
            $redemption->cancel();
        } catch (LogicException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        $rewardName = $redemption->reward->name;

        ActivityLog::record('redemption.cancelled', $redemption, [
            'reward_id' => $redemption->reward_id,
            'points_refunded' => $redemption->points_spent,
        ], $request->user());

        return redirect()
            ->route('redemptions.index')
            ->with('status', "Penukaran {$rewardName} dibatalkan. {$redemption->points_spent} poin dikembalikan ke saldo.");
    }
}
