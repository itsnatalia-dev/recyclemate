<?php

namespace App\Models;

use App\Enums\DepositMethod;
use App\Enums\DepositStatus;
use Database\Factories\DepositFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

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
