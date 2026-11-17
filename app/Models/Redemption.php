<?php

namespace App\Models;

use App\Enums\LedgerType;
use App\Enums\RedemptionStatus;
use Database\Factories\RedemptionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use LogicException;

#[Fillable(['user_id', 'reward_id', 'status', 'points_spent'])]
class Redemption extends Model
{
    /** @use HasFactory<RedemptionFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => RedemptionStatus::class,
            'points_spent' => 'integer',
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
     * @return BelongsTo<Reward, $this>
     */
    public function reward(): BelongsTo
    {
        return $this->belongsTo(Reward::class);
    }

    /**
     * @return HasMany<PointLedger, $this>
     */
    public function ledgers(): HasMany
    {
        return $this->hasMany(PointLedger::class);
    }

    /**
     * Redeem a reward, debiting the resident's points and reserving one unit of stock.
     */
    public static function redeem(User $user, Reward $reward): self
    {
        $redemption = DB::transaction(function () use ($user, $reward): self {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->getKey());
            $lockedReward = Reward::query()->lockForUpdate()->findOrFail($reward->getKey());

            if (! $lockedReward->is_active) {
                throw new LogicException('Reward ini sedang tidak tersedia.');
            }

            if ($lockedReward->stock < 1) {
                throw new LogicException('Stok reward ini sudah habis.');
            }

            if ($lockedUser->point_balance < $lockedReward->points_cost) {
                throw new LogicException('Saldo poinmu belum cukup untuk menukar reward ini.');
            }

            $redemption = self::create([
                'user_id' => $lockedUser->id,
                'reward_id' => $lockedReward->id,
                'status' => RedemptionStatus::Pending,
                'points_spent' => $lockedReward->points_cost,
            ]);

            PointLedger::create([
                'user_id' => $lockedUser->id,
                'redemption_id' => $redemption->id,
                'type' => LedgerType::Debit,
                'amount' => $lockedReward->points_cost,
                'balance_after' => $lockedUser->point_balance - $lockedReward->points_cost,
                'description' => 'Penukaran reward '.$lockedReward->name,
            ]);

            $lockedUser->decrement('point_balance', $lockedReward->points_cost);
            $lockedReward->decrement('stock');

            return $redemption;
        });

        return $redemption->refresh();
    }

    /**
     * Cancel a pending redemption and return the points and stock.
     */
    public function cancel(): void
    {
        DB::transaction(function (): void {
            $redemption = self::query()->lockForUpdate()->findOrFail($this->getKey());

            if (! $redemption->status->isPending()) {
                throw new LogicException('Penukaran ini sudah selesai diproses.');
            }

            $user = User::query()->lockForUpdate()->findOrFail($redemption->user_id);
            $reward = Reward::query()->lockForUpdate()->findOrFail($redemption->reward_id);

            PointLedger::create([
                'user_id' => $user->id,
                'redemption_id' => $redemption->id,
                'type' => LedgerType::Credit,
                'amount' => $redemption->points_spent,
                'balance_after' => $user->point_balance + $redemption->points_spent,
                'description' => 'Pengembalian poin reward '.$reward->name,
            ]);

            $user->increment('point_balance', $redemption->points_spent);
            $reward->increment('stock');

            $redemption->forceFill(['status' => RedemptionStatus::Cancelled])->save();
        });

        $this->refresh();
    }

    /**
     * Close a pending redemption as fulfilled.
     */
    public function fulfill(): void
    {
        DB::transaction(function (): void {
            $redemption = self::query()->lockForUpdate()->findOrFail($this->getKey());

            if (! $redemption->status->isPending()) {
                throw new LogicException('Penukaran ini sudah selesai diproses.');
            }

            $redemption->forceFill(['status' => RedemptionStatus::Fulfilled])->save();
        });

        $this->refresh();
    }
}
