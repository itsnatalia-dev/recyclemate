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

        $totalEstimatedWeight = round((float) (clone $verifiedDeposits)->sum('total_estimated_weight'), 2);
        $totalActualWeight = round((float) (clone $verifiedDeposits)->sum('total_actual_weight'), 2);
        $weightVariance = round($totalActualWeight - $totalEstimatedWeight, 2);

        $weightComparison = (clone $verifiedDeposits)
            ->with('user')
            ->latest('updated_at')
            ->limit(6)
            ->get(['id', 'user_id', 'total_estimated_weight', 'total_actual_weight', 'updated_at']);

        $chartMaxWeight = max(0.01, (float) $weightComparison->max(
            fn (Deposit $deposit): float => max(
                (float) $deposit->total_estimated_weight,
                (float) $deposit->total_actual_weight,
            ),
        ));

        $durationWindowStart = now()->subWeek();

        $durationSamples = Deposit::query()
            ->whereIn('status', [DepositStatus::Verified, DepositStatus::Completed])
            ->whereNotNull('verified_at')
            ->where('verified_at', '>=', $durationWindowStart)
            ->get(['id', 'created_at', 'verified_at'])
            ->map(fn (Deposit $deposit): float => round(
                $deposit->created_at->diffInMinutes($deposit->verified_at, true) / 60,
                2,
            ))
            ->sort()
            ->values()
            ->all();

        $durationStats = $this->depositDurationStats($durationSamples);
        [$durationAxisStep, $durationAxisMax] = $this->durationAxis($durationStats);

        return view('admin.dashboard', [
            'residentCount' => $residentCount,
            'partnerCount' => $partnerCount,
            'categoryCount' => $categoryCount,
            'depositCount' => Deposit::query()->count(),
            'totalWeight' => (clone $verifiedDeposits)->sum('total_actual_weight'),
            'totalPoints' => (clone $verifiedDeposits)->sum('total_points'),
            'pendingRedemptions' => Redemption::query()->where('status', RedemptionStatus::Pending)->count(),
            'totalEstimatedWeight' => $totalEstimatedWeight,
            'totalActualWeight' => $totalActualWeight,
            'weightVariance' => $weightVariance,
            'weightAccuracy' => $totalEstimatedWeight > 0
                ? round(max(0, 100 - abs($weightVariance) / $totalEstimatedWeight * 100), 1)
                : null,
            'weightComparison' => $weightComparison,
            'chartMaxWeight' => $chartMaxWeight,
            'durationWindowStart' => $durationWindowStart,
            'durationStats' => $durationStats,
            'durationAxisStep' => $durationAxisStep,
            'durationAxisMax' => $durationAxisMax,
            'recentDeposits' => Deposit::query()
                ->with(['user', 'partner'])
                ->latest()
                ->limit(5)
                ->get(),
        ]);
    }

    /**
     * Summarise a sorted list of durations with the five-number box plot values.
     *
     * @param  list<float>  $durations
     * @return array{
     *     count: int,
     *     min: float,
     *     max: float,
     *     q1: float,
     *     median: float,
     *     q3: float,
     *     iqr: float,
     *     whiskerLow: float,
     *     whiskerHigh: float,
     *     outliers: list<float>
     * }|null
     */
    private function depositDurationStats(array $durations): ?array
    {
        $count = count($durations);

        if ($count === 0) {
            return null;
        }

        $q1 = $this->quantile($durations, 0.25);
        $median = $this->quantile($durations, 0.5);
        $q3 = $this->quantile($durations, 0.75);
        $iqr = $q3 - $q1;
        $lowerFence = $q1 - 1.5 * $iqr;
        $upperFence = $q3 + 1.5 * $iqr;

        $nonOutliers = array_values(array_filter(
            $durations,
            fn (float $hours): bool => $hours >= $lowerFence && $hours <= $upperFence,
        ));

        $outliers = array_values(array_filter(
            $durations,
            fn (float $hours): bool => $hours < $lowerFence || $hours > $upperFence,
        ));

        return [
            'count' => $count,
            'min' => $durations[0],
            'max' => $durations[$count - 1],
            'q1' => round($q1, 2),
            'median' => round($median, 2),
            'q3' => round($q3, 2),
            'iqr' => round($iqr, 2),
            'whiskerLow' => round($nonOutliers === [] ? $durations[0] : $nonOutliers[0], 2),
            'whiskerHigh' => round($nonOutliers === [] ? $durations[$count - 1] : $nonOutliers[count($nonOutliers) - 1], 2),
            'outliers' => $outliers,
        ];
    }

    /**
     * Interpolate a percentile from an ascending list.
     *
     * @param  list<float>  $sortedValues
     */
    private function quantile(array $sortedValues, float $percentile): float
    {
        $count = count($sortedValues);

        if ($count === 1) {
            return $sortedValues[0];
        }

        $position = ($count - 1) * $percentile;
        $lowerIndex = (int) floor($position);
        $upperIndex = (int) ceil($position);
        $fraction = $position - $lowerIndex;

        return $sortedValues[$lowerIndex]
            + ($sortedValues[$upperIndex] - $sortedValues[$lowerIndex]) * $fraction;
    }

    /**
     * Pick a readable axis step and maximum for the duration box plot.
     *
     * @param  array{max: float}|null  $stats
     * @return array{0: float, 1: float}
     */
    private function durationAxis(?array $stats): array
    {
        if ($stats === null) {
            return [1.0, 4.0];
        }

        foreach ([0.5, 1, 2, 3, 6, 12, 24, 48, 96] as $step) {
            if ($stats['max'] <= $step * 4) {
                return [(float) $step, (float) ($step * 4)];
            }
        }

        $step = (float) (ceil($stats['max'] / 4 / 24) * 24);

        return [$step, $step * 4];
    }
}
