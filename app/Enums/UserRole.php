<?php

namespace App\Enums;

enum UserRole: string
{
    case User = 'user';
    case Partner = 'partner';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::User => 'Pengguna',
            self::Partner => 'Mitra',
            self::Admin => 'Admin',
        };
    }

    public function isStaff(): bool
    {
        return $this !== self::User;
    }
}
