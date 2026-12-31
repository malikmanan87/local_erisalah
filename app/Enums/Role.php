<?php

namespace App\Enums;

enum Role: string
{
    case SuperAdmin      = 'super_admin';
    case DepartmentAdmin = 'department_admin';
    case DepartmentHead  = 'department_head';
    case Officer         = 'officer';
    case Viewer          = 'viewer';

    public function label(): string
    {
        return lang('App.roles.' . $this->value);
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
