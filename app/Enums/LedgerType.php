<?php

namespace App\Enums;

enum LedgerType: string
{
    case Credit = 'credit';
    case Debit = 'debit';

    public function label(): string
    {
        return match ($this) {
            self::Credit => 'Poin masuk',
            self::Debit => 'Poin keluar',
        };
    }
}
