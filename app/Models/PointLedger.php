<?php

namespace App\Models;

use App\Enums\LedgerType;
use Database\Factories\PointLedgerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

#[Fillable([
    'user_id',
    'deposit_id',
    'redemption_id',
    'type',
    'amount',
    'balance_after',
    'description',
])]
class PointLedger extends Model
{
    /** @use HasFactory<PointLedgerFactory> */
    use HasFactory;

    /**
     * Ledger rows have no updated_at column.
     */
    public const UPDATED_AT = null;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => LedgerType::class,
            'amount' => 'integer',
            'balance_after' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new LogicException('Point ledger entries are append-only and cannot be updated.');
        });

        static::deleting(function (): never {
            throw new LogicException('Point ledger entries are append-only and cannot be deleted.');
        });
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Deposit, $this>
     */
    public function deposit(): BelongsTo
    {
        return $this->belongsTo(Deposit::class);
    }

    /**
     * @return BelongsTo<Redemption, $this>
     */
    public function redemption(): BelongsTo
    {
        return $this->belongsTo(Redemption::class);
    }
}
