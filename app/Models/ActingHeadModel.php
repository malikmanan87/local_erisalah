<?php

namespace App\Models;

use App\Enums\Role;
use CodeIgniter\Model;

/**
 * Officers who have the powers of the head for a number of days.
 */
class ActingHeadModel extends Model
{
    protected $table         = 'acting_heads';
    protected $returnType    = 'array';
    protected $allowedFields = ['department_id', 'user_id', 'starts_on', 'ends_on', 'appointed_by', 'created_at', 'ended_at', 'ended_by'];

    /**
     * The officer who acts as head today. An account that was deactivated, moved or given another role does not count.
     *
     * @return array<string, mixed>|null
     */
    public function current(int $departmentId): ?array
    {
        return $this->select('acting_heads.*, users.name')
            ->join('users', 'users.id = acting_heads.user_id')
            ->where(['acting_heads.department_id' => $departmentId, 'acting_heads.ended_at' => null, 'acting_heads.starts_on <=' => date('Y-m-d'), 'acting_heads.ends_on >=' => date('Y-m-d')])
            ->where(['users.is_active' => 1, 'users.role' => Role::Officer->value, 'users.department_id' => $departmentId])
            ->first();
    }

    /**
     * Everyone who acts as head now or will do so later.
     *
     * @return list<int> User ids
     */
    public function appointedIds(int $departmentId): array
    {
        return array_map(intval(...), array_column(
            $this->select('user_id')->where(['department_id' => $departmentId, 'ended_at' => null, 'ends_on >=' => date('Y-m-d')])->findAll(),
            'user_id',
        ));
    }

    /**
     * @return list<array<string, mixed>> Newest first, each with its "state"
     */
    public function forDepartment(int $departmentId): array
    {
        $today = date('Y-m-d');
        $rows  = $this->select('acting_heads.*, users.name, giver.name AS appointed_by_name')
            ->join('users', 'users.id = acting_heads.user_id')
            ->join('users AS giver', 'giver.id = acting_heads.appointed_by')
            ->where('acting_heads.department_id', $departmentId)
            ->orderBy('acting_heads.id', 'DESC')
            ->findAll();

        return array_map(static fn (array $row): array => $row + ['state' => match (true) {
            $row['ended_at'] !== null || $row['ends_on'] < $today => 'ended',
            $row['starts_on'] > $today                            => 'scheduled',
            default                                               => 'active',
        }], $rows);
    }

    /**
     * @param array<string, mixed> $by
     *
     * @return bool False when someone else already acts on one of these days
     */
    public function appoint(int $departmentId, int $userId, string $from, string $to, array $by): bool
    {
        $this->db->transException(true)->transStart();
        // Two appointments at the same moment would otherwise not see each other.
        $this->db->query('SELECT id FROM departments WHERE id = ? FOR UPDATE', [$departmentId]);

        $free = $this->where(['department_id' => $departmentId, 'ended_at' => null, 'starts_on <=' => $to, 'ends_on >=' => $from])->countAllResults() === 0;

        if ($free) {
            $this->insert([
                'department_id' => $departmentId, 'user_id' => $userId, 'starts_on' => $from, 'ends_on' => $to,
                'appointed_by'  => (int) $by['id'], 'created_at' => date('Y-m-d H:i:s'),
            ]);
            model(AuditLogModel::class)->record('acting_head_appointed', $by, 'department', $departmentId, ['user_id' => $userId, 'from' => $from, 'to' => $to]);
        }

        $this->db->transComplete();

        return $free;
    }

    /**
     * @param array<string, mixed> $appointment
     * @param array<string, mixed> $by
     */
    public function stop(array $appointment, array $by): void
    {
        $this->db->transException(true)->transStart();
        $this->update($appointment['id'], ['ended_at' => date('Y-m-d H:i:s'), 'ended_by' => (int) $by['id']]);
        service('notifications')->forgetHeadTasks((int) $appointment['user_id']);
        model(AuditLogModel::class)->record('acting_head_ended', $by, 'department', (int) $appointment['department_id'], ['user_id' => (int) $appointment['user_id']]);
        $this->db->transComplete();
    }
}
