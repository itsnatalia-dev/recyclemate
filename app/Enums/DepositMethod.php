<?php

namespace App\Enums;

enum DepositMethod: string
{
    case Dropoff = 'dropoff';
    case Pickup = 'pickup';

    public function label(): string
    {
        return match ($this) {
            self::Dropoff => 'Antar sendiri',
            self::Pickup => 'Dijemput',
        };
    }
}
