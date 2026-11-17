<?php

namespace App\Http\Controllers;

use App\Enums\DepositStatus;
use App\Enums\LedgerType;
use App\Models\DepositItem;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class HistoryController extends Controller
{
    /**
     * Conservative estimate of CO2e avoided per kilogram of recyclables diverted from landfill.
     */
    private const CO2E_KILOGRAMS_PER_KILOGRAM = 0.5;

    /**
     * Show the resident's impact summary and deposit history.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $requestedStatus = $request->query('status');

        $status = is_string($requestedStatus)
            ? DepositStatus::tryFrom($requestedStatus)
            : null;

        $settledStatuses = [DepositStatus::Verified, DepositStatus::Completed];

        $deposits = $user->deposits()
            ->with(['partner', 'items.category'])
            ->when($status !== null, fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $settledDeposits = $user->deposits()->whereIn('status', $settledStatuses);

        $totalWeight = round((float) (clone $settledDeposits)->sum('total_actual_weight'), 2);
        $totalPoints = (int) (clone $settledDeposits)->sum('total_points');

        $categoryImpact = DepositItem::query()
            ->whereHas('deposit', fn ($query) => $query
                ->where('user_id', $user->id)
                ->whereIn('status', $settledStatuses))
            ->with('category')
            ->get()
            ->groupBy('waste_category_id')
            ->map(function (Collection $items) use ($totalWeight): array {
                $weight = round((float) $items->sum('actual_weight'), 2);

                return [
                    'category' => $items->first()->category,
                    'weight' => $weight,
                    'points' => (int) $items->sum('points'),
                    'share' => $totalWeight > 0 ? round($weight / $totalWeight * 100, 1) : 0.0,
                ];
            })
            ->sortByDesc('weight')
            ->values();

        return view('history.index', [
            'deposits' => $deposits,
            'status' => $status,
            'settledCount' => (clone $settledDeposits)->count(),
            'totalWeight' => $totalWeight,
            'totalPoints' => $totalPoints,
            'co2eSaved' => round($totalWeight * self::CO2E_KILOGRAMS_PER_KILOGRAM, 1),
            'categoryImpact' => $categoryImpact,
        ]);
    }

    /**
     * Show the resident's point ledger entries.
     */
    public function points(Request $request): View
    {
        $user = $request->user();

        $entries = $user->pointLedgers()
            ->with('deposit')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15);

        return view('history.points', [
            'entries' => $entries,
            'balance' => $user->point_balance,
            'totalCredit' => (int) $user->pointLedgers()->where('type', LedgerType::Credit)->sum('amount'),
            'totalDebit' => (int) $user->pointLedgers()->where('type', LedgerType::Debit)->sum('amount'),
        ]);
    }
}
