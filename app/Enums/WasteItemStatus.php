<?php

namespace App\Enums;

enum WasteItemStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Belum diajukan',
            self::Submitted => 'Sudah diajukan',
        };
    }
}
