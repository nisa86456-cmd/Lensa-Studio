<?php

namespace App\Enums;

enum UserRole: string
{
    case SuperAdmin = 'super_admin';
    case Admin = 'admin';

    /**
     * Label peran dalam bahasa Indonesia untuk ditampilkan di antarmuka.
     */
    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Admin Super',
            self::Admin => 'Admin',
        };
    }
}
