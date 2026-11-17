<?php

namespace App\Models;

use Database\Factories\DepositItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'deposit_id',
    'waste_category_id',
    'estimated_weight',
    'actual_weight',
    'points_per_kg',
    'points',
])]
class DepositItem extends Model
{
    /** @use HasFactory<DepositItemFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'estimated_weight' => 'decimal:2',
            'actual_weight' => 'decimal:2',
            'points_per_kg' => 'integer',
            'points' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Deposit, $this>
     */
    public function deposit(): BelongsTo
    {
        return $this->belongsTo(Deposit::class);
    }

    /**
     * @return BelongsTo<WasteCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(WasteCategory::class, 'waste_category_id');
    }

    /**
     * Estimated points based on the rate snapshotted when the deposit was submitted.
     */
    public function estimatedPoints(): int
    {
        return (int) round((float) $this->estimated_weight * $this->points_per_kg);
    }
}
