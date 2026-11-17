<?php

namespace App\Enums;

enum DepositStatus: string
{
    case Submitted = 'submitted';
    case Confirmed = 'confirmed';
    case PickingUp = 'picking_up';
    case Verified = 'verified';
    case Completed = 'completed';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'Diajukan',
            self::Confirmed => 'Dikonfirmasi',
            self::PickingUp => 'Dalam Penjemputan',
            self::Verified => 'Diverifikasi',
            self::Completed => 'Selesai',
            self::Rejected => 'Ditolak',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Submitted => 'badge-info',
            self::Confirmed => 'badge-info',
            self::PickingUp => 'badge-warning',
            self::Verified => 'badge-success',
            self::Completed => 'badge-success',
            self::Rejected => 'badge-danger',
            self::Cancelled => 'badge-neutral',
        };
    }

    public function isOpen(): bool
    {
        return in_array($this, [self::Submitted, self::Confirmed, self::PickingUp], true);
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::Completed, self::Rejected, self::Cancelled], true);
    }

    /**
     * Users may cancel their own deposit until it is verified (business rule 3).
     */
    public function canBeCancelledByUser(): bool
    {
        return in_array($this, [self::Submitted, self::Confirmed, self::PickingUp], true);
    }
}
