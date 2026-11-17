<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RedemptionStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Redemption;
use App\Notifications\InAppNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use LogicException;

class RedemptionController extends Controller
{
    /**
     * Status filters available on the redemption list.
     *
     * @var array<string, string>
     */
    private const FILTERS = [
        'pending' => 'Menunggu',
        'fulfilled' => 'Dipenuhi',
        'cancelled' => 'Dibatalkan',
        'all' => 'Semua',
    ];

    /**
     * Show every redemption with filters.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Redemption::class);

        $search = trim($request->string('q')->toString());
        $status = $request->string('status')->toString();

        if (! array_key_exists($status, self::FILTERS)) {
            $status = 'pending';
        }

        $redemptions = Redemption::query()
            ->with(['user', 'reward'])
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search): void {
                $query
                    ->whereHas('user', fn ($user) => $user
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%"))
                    ->orWhereHas('reward', fn ($reward) => $reward->where('name', 'like', "%{$search}%"));
            }))
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.redemptions.index', [
            'redemptions' => $redemptions,
            'search' => $search,
            'status' => $status,
            'filters' => self::FILTERS,
            'pendingCount' => Redemption::query()->where('status', RedemptionStatus::Pending)->count(),
            'fulfilledCount' => Redemption::query()->where('status', RedemptionStatus::Fulfilled)->count(),
            'cancelledCount' => Redemption::query()->where('status', RedemptionStatus::Cancelled)->count(),
            'totalPointsSpent' => (int) Redemption::query()
                ->where('status', '!=', RedemptionStatus::Cancelled)
                ->sum('points_spent'),
        ]);
    }

    /**
     * Mark a pending redemption as fulfilled.
     */
    public function fulfill(Request $request, Redemption $redemption): RedirectResponse
    {
        Gate::authorize('update', $redemption);

        $redemption->load(['reward', 'user']);

        try {
            $redemption->fulfill();
        } catch (LogicException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        ActivityLog::record('redemption.fulfilled', $redemption, [
            'reward_id' => $redemption->reward_id,
            'points_spent' => $redemption->points_spent,
        ], $request->user());

        $redemption->user->notify(new InAppNotification(
            title: 'Reward sudah dipenuhi',
            message: "Penukaran {$redemption->reward->name} (#{$redemption->id}) sudah dipenuhi. Silakan hubungi admin untuk pengambilan.",
            url: route('redemptions.index'),
            status: 'fulfilled',
        ));

        return back()->with('status', "Penukaran {$redemption->reward->name} ditandai dipenuhi.");
    }

    /**
     * Cancel a pending redemption and refund the resident's points.
     */
    public function cancel(Request $request, Redemption $redemption): RedirectResponse
    {
        Gate::authorize('update', $redemption);

        $redemption->load(['reward', 'user']);

        try {
            $redemption->cancel();
        } catch (LogicException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        ActivityLog::record('redemption.cancelled', $redemption, [
            'reward_id' => $redemption->reward_id,
            'points_refunded' => $redemption->points_spent,
        ], $request->user());

        $redemption->user->notify(new InAppNotification(
            title: 'Penukaran reward dibatalkan',
            message: "Penukaran {$redemption->reward->name} dibatalkan. {$redemption->points_spent} poin sudah dikembalikan ke saldo.",
            url: route('redemptions.index'),
            status: 'cancelled',
        ));

        return back()->with('status', "Penukaran {$redemption->reward->name} dibatalkan dan poin warga dikembalikan.");
    }
}
