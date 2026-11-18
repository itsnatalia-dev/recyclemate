<?php

namespace App\Models;

use App\Enums\DepositMethod;
use App\Enums\DepositStatus;
use App\Enums\LedgerType;
use App\Enums\WasteItemStatus;
use Database\Factories\DepositFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;
use LogicException;

#[Fillable([
    'user_id',
    'partner_id',
    'method',
    'scheduled_at',
    'status',
    'total_estimated_weight',
    'total_actual_weight',
    'total_points',
    'rejection_reason',
    'cancelled_at',
    'verified_at',
])]
class Deposit extends Model
{
    /** @use HasFactory<DepositFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'method' => DepositMethod::class,
            'status' => DepositStatus::class,
            'scheduled_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'verified_at' => 'datetime',
            'total_estimated_weight' => 'decimal:2',
            'total_actual_weight' => 'decimal:2',
            'total_points' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Partner, $this>
     */
    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    /**
     * @return HasMany<DepositItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(DepositItem::class);
    }

    /**
     * @return HasOne<PointLedger, $this>
     */
    public function credit(): HasOne
    {
        return $this->hasOne(PointLedger::class);
    }

    public function canBeCancelledByUser(): bool
    {
        return $this->status->canBeCancelledByUser();
    }

    /**
     * Cancel an open deposit and return its waste items to the resident's drafts.
     */
    public function cancelByUser(): void
    {
        DB::transaction(function (): void {
            $deposit = self::query()->lockForUpdate()->findOrFail($this->getKey());

            if (! $deposit->canBeCancelledByUser()) {
                throw new LogicException('Setoran ini tidak dapat dibatalkan lagi.');
            }

            $deposit->releaseWasteItems();

            $deposit->forceFill([
                'status' => DepositStatus::Cancelled,
                'cancelled_at' => now(),
            ])->save();
        });

        $this->refresh();
    }

    /**
     * Accept a submitted deposit.
     */
    public function confirm(): void
    {
        DB::transaction(function (): void {
            $deposit = self::query()->lockForUpdate()->findOrFail($this->getKey());

            if ($deposit->status !== DepositStatus::Submitted) {
                throw new LogicException('Hanya setoran yang baru diajukan yang dapat dikonfirmasi.');
            }

            $deposit->forceFill(['status' => DepositStatus::Confirmed])->save();
        });

        $this->refresh();
    }

    /**
     * Mark a confirmed pickup deposit as being collected.
     */
    public function startPickup(): void
    {
        DB::transaction(function (): void {
            $deposit = self::query()->lockForUpdate()->findOrFail($this->getKey());

            if ($deposit->method !== DepositMethod::Pickup) {
                throw new LogicException('Setoran antar sendiri tidak memiliki tahap penjemputan.');
            }

            if ($deposit->status !== DepositStatus::Confirmed) {
                throw new LogicException('Setoran harus dikonfirmasi sebelum dijemput.');
            }

            $deposit->forceFill(['status' => DepositStatus::PickingUp])->save();
        });

        $this->refresh();
    }

    /**
     * Reject a deposit and release its waste items so the resident can resubmit.
     */
    public function reject(string $reason): void
    {
        DB::transaction(function () use ($reason): void {
            $deposit = self::query()->lockForUpdate()->findOrFail($this->getKey());

            if (! $deposit->status->isOpen()) {
                throw new LogicException('Setoran ini sudah selesai diproses.');
            }

            $deposit->releaseWasteItems();

            $deposit->forceFill([
                'status' => DepositStatus::Rejected,
                'rejection_reason' => $reason,
            ])->save();
        });

        $this->refresh();
    }

    /**
     * Record actual weights, compute points, and credit the resident's balance.
     *
     * @param  array<int, float|int|string>  $actualWeights  Actual weight keyed by deposit item id.
     */
    public function verify(array $actualWeights): void
    {
        DB::transaction(function () use ($actualWeights): void {
            $deposit = self::query()
                ->with('items')
                ->lockForUpdate()
                ->findOrFail($this->getKey());

            if (! in_array($deposit->status, [DepositStatus::Confirmed, DepositStatus::PickingUp], true)) {
                throw new LogicException('Setoran ini belum siap diverifikasi.');
            }

            if ($deposit->credit()->exists()) {
                throw new LogicException('Poin untuk setoran ini sudah pernah diberikan.');
            }

            $totalWeight = 0.0;
            $totalPoints = 0;

            foreach ($deposit->items as $item) {
                $key = $item->getKey();

                if (! array_key_exists($key, $actualWeights)) {
                    throw new LogicException("Berat aktual untuk item #{$key} belum diisi.");
                }

                $weight = round((float) $actualWeights[$key], 2);
                $points = (int) round($weight * $item->points_per_kg);

                $item->forceFill([
                    'actual_weight' => $weight,
                    'points' => $points,
                ])->save();

                $totalWeight += $weight;
                $totalPoints += $points;
            }

            $user = User::query()->lockForUpdate()->findOrFail($deposit->user_id);
            $balanceAfter = $user->point_balance + $totalPoints;

            PointLedger::create([
                'user_id' => $user->id,
                'deposit_id' => $deposit->id,
                'type' => LedgerType::Credit,
                'amount' => $totalPoints,
                'balance_after' => $balanceAfter,
                'description' => 'Poin dari setoran #'.$deposit->id,
            ]);

            $user->increment('point_balance', $totalPoints);

            $deposit->forceFill([
                'status' => DepositStatus::Verified,
                'total_actual_weight' => round($totalWeight, 2),
                'total_points' => $totalPoints,
                'verified_at' => now(),
            ])->save();
        });

        $this->refresh();
    }

    /**
     * Close a verified deposit.
     */
    public function complete(): void
    {
        DB::transaction(function (): void {
            $deposit = self::query()->lockForUpdate()->findOrFail($this->getKey());

            if ($deposit->status !== DepositStatus::Verified) {
                throw new LogicException('Hanya setoran terverifikasi yang dapat diselesaikan.');
            }

            $deposit->forceFill(['status' => DepositStatus::Completed])->save();
        });

        $this->refresh();
    }

    /**
     * Estimated points from the snapshotted category rates.
     */
    public function estimatedPoints(): int
    {
        return (int) $this->items->sum(fn (DepositItem $item): int => $item->estimatedPoints());
    }

    /**
     * Return the waste items of this deposit to the resident's drafts.
     */
    private function releaseWasteItems(): void
    {
        WasteItem::query()
            ->where('deposit_id', $this->getKey())
            ->update([
                'deposit_id' => null,
                'status' => WasteItemStatus::Draft->value,
            ]);
    }

    #[Scope]
    protected function open(Builder $query): Builder
    {
        return $query->whereIn('status', [
            DepositStatus::Submitted,
            DepositStatus::Confirmed,
            DepositStatus::PickingUp,
        ]);
    }

    #[Scope]
    protected function forPartner(Builder $query, Partner $partner): Builder
    {
        return $query->whereBelongsTo($partner);
    }
}
