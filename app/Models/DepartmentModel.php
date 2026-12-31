<?php

namespace App\Models;

use App\Enums\Role;
use CodeIgniter\Model;

class DepartmentModel extends Model
{
    protected $table           = 'departments';
    protected $returnType      = 'array';
    protected $allowedFields   = ['code', 'name', 'is_active'];
    protected $useTimestamps   = true;
    protected $validationRules = [
        'id'   => 'permit_empty|is_natural_no_zero',
        'code' => [
            'label' => 'App.departments.code',
            'rules' => 'required|min_length[2]|max_length[10]|regex_match[/\A[A-Z0-9]+\z/]|is_unique[departments.code,id,{id}]',
        ],
        'name' => ['label' => 'App.departments.name', 'rules' => 'required|max_length[150]'],
    ];
    protected $validationMessages = [
        'code' => [
            'regex_match' => 'App.departments.codeFormat',
            'is_unique'   => 'App.departments.codeTaken',
        ],
    ];

    /**
     * @param array<string, string>     $data
     * @param array<string, int|string> $settings What the department starts with; it can change them later
     *
     * @return false|int The new id, or false when the data is not valid
     */
    public function register(array $data, array $settings): false|int
    {
        $this->db->transException(true)->transStart();
        $id = $this->insert($data);

        if ($id !== false) {
            $this->db->table('department_settings')->insert($settings + ['department_id' => $id, 'updated_at' => date('Y-m-d H:i:s')]);
        }

        $this->db->transComplete();

        return $id === false ? false : (int) $id;
    }

    /**
     * Every department with the number of active users, admins and heads.
     *
     * @return list<array<string, mixed>>
     */
    public function withStaffCounts(): array
    {
        $admin = $this->db->escape(Role::DepartmentAdmin->value);
        $head  = $this->db->escape(Role::DepartmentHead->value);

        $rows = $this->db->table('departments d')
            ->select('d.id, d.code, d.name, d.is_active, COUNT(u.id) AS user_count')
            ->select("COALESCE(SUM(CASE WHEN u.role = {$admin} THEN 1 ELSE 0 END), 0) AS admin_count", false)
            ->select("COALESCE(SUM(CASE WHEN u.role = {$head} THEN 1 ELSE 0 END), 0) AS head_count", false)
            ->join('users u', 'u.department_id = d.id AND u.is_active = 1', 'left')
            ->groupBy('d.id, d.code, d.name, d.is_active')
            ->orderBy('d.name')
            ->get()->getResultArray();

        // A department can exchange letters only once someone can receive and review them.
        return array_map(static fn (array $row): array => $row + [
            'is_ready' => $row['is_active'] && $row['admin_count'] > 0 && $row['head_count'] > 0,
        ], $rows);
    }

    /**
     * Active departments, plus one that must stay selectable even if inactive.
     *
     * @return list<array<string, mixed>>
     */
    public function selectable(?int $includeId = null): array
    {
        $this->groupStart()->where('is_active', 1);

        if ($includeId !== null) {
            $this->orWhere('id', $includeId);
        }

        return $this->groupEnd()->orderBy('name')->findAll();
    }
}
