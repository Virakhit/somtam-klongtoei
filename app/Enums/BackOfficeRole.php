<?php

namespace App\Enums;

enum BackOfficeRole: string
{
    case Shop = 'shop';
    case Admin = 'admin';
    case Employee = 'employee';

    public function label(): string
    {
        return match ($this) {
            self::Shop => 'ร้านค้า',
            self::Admin => 'ผู้ดูแลระบบ',
            self::Employee => 'พนักงาน',
        };
    }

    public function dashboardRoute(): string
    {
        return 'back-office.'.$this->value;
    }

    public function loginRoute(): string
    {
        return $this === self::Employee ? 'employee.login' : 'login';
    }
}
