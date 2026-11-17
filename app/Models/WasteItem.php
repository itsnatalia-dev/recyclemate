<?php

namespace App\Models;

use App\Enums\WasteItemStatus;
use Database\Factories\WasteItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'deposit_id',
    'waste_category_id',
    'estimated_weight',
    'quantity',
    'notes',
    'photo_path',
    'status',
])]
class WasteItem extends Model
{
    /** @use HasFactory<WasteItemFactory> */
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
            'quantity' => 'integer',
            'status' => WasteItemStatus::class,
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
     * @return BelongsTo<WasteCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(WasteCategory::class, 'waste_category_id');
    }

    /**
     * @return BelongsTo<Deposit, $this>
     */
    public function deposit(): BelongsTo
    {
        return $this->belongsTo(Deposit::class);
    }

    /**
     * Estimated points based on the category's current rate.
     */
    public function estimatedPoints(): int
    {
        return (int) round((float) $this->estimated_weight * $this->category->points_per_kg);
    }

    #[Scope]
    protected function draft(Builder $query): Builder
    {
        return $query->where('status', WasteItemStatus::Draft);
    }

    #[Scope]
    protected function submitted(Builder $query): Builder
    {
        return $query->where('status', WasteItemStatus::Submitted);
    }
}
