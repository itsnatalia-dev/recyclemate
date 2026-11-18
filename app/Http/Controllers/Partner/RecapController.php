<?php

namespace App\Http\Controllers\Partner;

use App\Enums\DepositStatus;
use App\Http\Controllers\Controller;
use App\Models\Deposit;
use App\Models\DepositItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class RecapController extends Controller
{
    /**
     * Period filters available on the partner recap page.
     *
     * @var array<string, string>
     */
    private const PERIODS = [
        '7' => '7 hari',
        '30' => '30 hari',
        '90' => '90 hari',
        'all' => 'Semua',
    ];

    /**
     * Settled deposit statuses counted in the recap.
     *
     * @var list<DepositStatus>
     */
    private const SETTLED_STATUSES = [
        DepositStatus::Verified,
        DepositStatus::Completed,
    ];

    /**
     * Show the partner's verified waste recap.
     */
    public function __invoke(Request $request): View
    {
        $partner = $request->user()->partner()->with('wasteCategories')->first();

        if ($partner === null) {
            return view('partner.recap.index', [
                'partner' => null,
                'periods' => self::PERIODS,
                'activePeriod' => '30',
                'settledCount' => 0,
                'totalWeight' => 0.0,
                'totalPoints' => 0,
                'averageWeight' => 0.0,
                'categoryBreakdown' => collect(),
                'monthlyTrend' => collect(),
                'trendMax' => 1.0,
                'trendTotal' => 0.0,
                'recentDeposits' => null,
            ]);
        }

        $activePeriod = $request->string('periode')->toString();

        if (! array_key_exists($activePeriod, self::PERIODS)) {
            $activePeriod = '30';
        }

        $periodStart = $activePeriod === 'all'
            ? null
            : now()->subDays((int) $activePeriod)->startOfDay();

        $settledQuery = fn (): Builder => Deposit::query()
            ->forPartner($partner)
            ->whereIn('status', self::SETTLED_STATUSES);

        $applyPeriod = function (Builder $query) use ($periodStart): Builder {
            if ($periodStart === null) {
                return $query;
            }

            return $query
                ->whereNotNull('verified_at')
                ->where('verified_at', '>=', $periodStart);
        };

        $visibleDeposits = $applyPeriod($settledQuery());

        $settledCount = (clone $visibleDeposits)->count();
        $totalWeight = round((float) (clone $visibleDeposits)->sum('total_actual_weight'), 2);
        $totalPoints = (int) (clone $visibleDeposits)->sum('total_points');
        $averageWeight = $settledCount > 0 ? round($totalWeight / $settledCount, 2) : 0.0;

        $categoryBreakdown = DepositItem::query()
            ->whereHas('deposit', function (Builder $query) use ($partner, $applyPeriod): void {
                $applyPeriod($query
                    ->forPartner($partner)
                    ->whereIn('status', self::SETTLED_STATUSES));
            })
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

        [$monthlyTrend, $trendMax, $trendTotal] = $this->monthlyTrend($settledQuery());

        $recentDeposits = $applyPeriod($settledQuery())
            ->with(['user', 'items.category'])
            ->orderByDesc('verified_at')
            ->orderByDesc('id')
            ->paginate(8)
            ->withQueryString();

        return view('partner.recap.index', [
            'partner' => $partner,
            'periods' => self::PERIODS,
            'activePeriod' => $activePeriod,
            'settledCount' => $settledCount,
            'totalWeight' => $totalWeight,
            'totalPoints' => $totalPoints,
            'averageWeight' => $averageWeight,
            'categoryBreakdown' => $categoryBreakdown,
            'monthlyTrend' => $monthlyTrend,
            'trendMax' => $trendMax,
            'trendTotal' => $trendTotal,
            'recentDeposits' => $recentDeposits,
        ]);
    }

    /**
     * Build the last six months of verified weight.
     *
     * @return array{0: Collection<int, array{label: string, short: string, weight: float}>, 1: float, 2: float}
     */
    private function monthlyTrend(Builder $settledQuery): array
    {
        $trendStart = now()->startOfMonth()->subMonths(5);

        $weightByMonth = $settledQuery
            ->whereNotNull('verified_at')
            ->where('verified_at', '>=', $trendStart)
            ->get(['verified_at', 'total_actual_weight'])
            ->groupBy(fn ($deposit): string => $deposit->verified_at->format('Y-m'))
            ->map(fn (Collection $deposits): float => round((float) $deposits->sum('total_actual_weight'), 2));

        $monthlyTrend = collect(range(0, 5))->map(function (int $offset) use ($trendStart, $weightByMonth): array {
            $month = $trendStart->copy()->addMonths($offset);

            return [
                'label' => $month->translatedFormat('M Y'),
                'short' => $month->translatedFormat('M'),
                'weight' => (float) $weightByMonth->get($month->format('Y-m'), 0.0),
            ];
        });

        return [
            $monthlyTrend,
            max(1.0, (float) $monthlyTrend->max('weight')),
            round((float) $monthlyTrend->sum('weight'), 2),
        ];
    }
}
