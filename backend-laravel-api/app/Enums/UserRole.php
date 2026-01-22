<?php

namespace App\Enums;

enum UserRole: string
{
    case SUPERADMIN = 'superadmin';
    case HR = 'hr';
    case FINANCE = 'finance';
    case WORKER = 'worker';

    public function label(): string
    {
        return match($this) {
            self::SUPERADMIN => 'Super Admin',
            self::HR => 'HR',
            self::FINANCE => 'Finance',
            self::WORKER => 'Worker',
        };
    }
}
