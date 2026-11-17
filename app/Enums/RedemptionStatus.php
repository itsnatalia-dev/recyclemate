<?php

namespace App\Enums;

enum RedemptionStatus: string
{
    case Pending = 'pending';
    case Fulfilled = 'fulfilled';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu',
            self::Fulfilled => 'Dipenuhi',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Pending => 'badge-warning',
            self::Fulfilled => 'badge-success',
            self::Cancelled => 'badge-neutral',
        };
    }

    public function isPending(): bool
    {
        return $this === self::Pending;
    }
}
