<?php

namespace App\Models;

use CodeIgniter\Model;

class DepartmentSettingModel extends Model
{
    /**
     * Used until a department saves its own settings.
     */
    public const DEFAULTS = [
        'incoming_format'  => '{DEPT}/IN/{YEAR}/{NO}',
        'outgoing_format'  => '{DEPT}/OUT/{YEAR}/{NO}',
        'reference_format' => '',
        'number_digits'    => 4,
        'restart_yearly'   => 1,
        'due_days'         => 7,
    ];

    protected $table            = 'department_settings';
    protected $primaryKey       = 'department_id';
    protected $useAutoIncrement = false;
    protected $returnType       = 'array';
    protected $allowedFields    = [];

    /**
     * @return array{incoming_format: string, outgoing_format: string, reference_format: string, number_digits: int, restart_yearly: int, due_days: int}
     */
    public function forDepartment(int $departmentId): array
    {
        $row = $this->find($departmentId) ?? [];

        foreach (self::DEFAULTS as $name => $default) {
            $settings[$name] = is_int($default) ? (int) ($row[$name] ?? $default) : ($row[$name] ?? $default);
        }

        return $settings;
    }
}
