<?php

namespace App\Libraries;

use App\Exceptions\LetterConflict;
use App\Models\AuditLogModel;
use App\Models\DepartmentSettingModel;
use App\Models\LetterModel;

/**
 * Gives out letter numbers in the format each department has chosen. A department has three
 * series: incoming and outgoing registration numbers, and its own reference numbers.
 */
class LetterNumbers extends LetterChanges
{
    public const TYPES = ['incoming', 'outgoing', 'reference'];

    /**
     * Takes the next number. Must run inside a transaction: the row stays locked until commit,
     * so two letters saved at the same moment cannot get the same number.
     *
     * @return array{text: string, number: int, base: string, year: int}
     */
    public function next(int $departmentId, string $type): array
    {
        $settings = model(DepartmentSettingModel::class)->forDepartment($departmentId);
        $year     = $this->period($settings, $type);

        $this->db->query(
            'INSERT INTO number_sequences (department_id, direction, year, last_number) VALUES (?, ?, ?, 1)
             ON DUPLICATE KEY UPDATE last_number = last_number + 1',
            [$departmentId, $type, $year],
        );
        $first = $this->lastNumber($departmentId, $type, $year);
        $taken = $this->firstFree($departmentId, $type, $settings, $first);

        if ($taken['number'] !== $first) {
            $this->setLastNumber($departmentId, $type, $year, $taken['number']);
        }

        return $taken;
    }

    /**
     * What next() would give now, without taking it.
     *
     * @return array{text: string, number: int, base: string, year: int}
     */
    public function peek(int $departmentId, string $type): array
    {
        $settings = model(DepartmentSettingModel::class)->forDepartment($departmentId);

        return $this->firstFree($departmentId, $type, $settings, $this->lastNumber($departmentId, $type, $this->period($settings, $type)) + 1);
    }

    /**
     * @param array<string, int|string> $settings
     */
    public function isTaken(int $departmentId, string $type, array $settings, int $number): bool
    {
        return $this->inUse($departmentId, $type, $this->build($departmentId, $type, $settings, $number)['text']);
    }

    /**
     * @param array<string, int|string> $settings Already validated
     * @param array<string, int>        $next     Next numbers the user changed, by type
     * @param array<string, mixed>      $user     Whose department it is
     */
    public function saveSettings(array $settings, array $next, array $user): void
    {
        $this->transaction(function () use ($settings, $next, $user): void {
            $departmentId = (int) $user['department_id'];
            $old          = model(DepartmentSettingModel::class)->forDepartment($departmentId);
            $changes      = [];

            foreach ($settings as $name => $value) {
                if ($old[$name] !== $value) {
                    $changes[$name] = [$old[$name], $value];
                }
            }

            foreach (self::TYPES as $type) {
                $year    = $this->period($settings, $type);
                $oldYear = $this->period($old, $type);
                $last    = $this->lastNumber($departmentId, $type, $oldYear);

                if (isset($next[$type])) {
                    $this->setLastNumber($departmentId, $type, $year, $next[$type] - 1);
                    $changes["{$type}_next"] = [$last + 1, $next[$type]];
                } elseif ($year !== $oldYear) {
                    // Another way of restarting does not begin again at 1 straight away.
                    $this->setLastNumber($departmentId, $type, $year, max($last, $this->lastNumber($departmentId, $type, $year)));
                }
            }

            if ($changes === []) {
                return;
            }

            $this->db->table('department_settings')->upsert($settings + ['department_id' => $departmentId, 'updated_at' => date('Y-m-d H:i:s')]);
            model(AuditLogModel::class)->record('settings_updated', $user, 'department', $departmentId, $changes);
        });
    }

    /**
     * Gives a letter another running number. The rest of its number stays the same.
     *
     * @param array<string, mixed> $user
     */
    public function renumber(int $id, int $version, string $direction, int $number, bool $mayJump, string $reason, array $user): void
    {
        $this->change($id, $version, LetterModel::RENUMBER_STATUSES[$direction], function (array $letter) use ($direction, $number, $mayJump, $reason, $user): ?array {
            if ($letter['direction'] !== $direction || $letter['number_base'] === null) {
                throw new LetterConflict('App.letters.numberLocked');
            }

            $old = (int) $letter['running_no'];

            if ($number === $old) {
                return null;
            }

            $departmentId = (int) $letter['department_id'];
            $year         = (int) $letter['number_year'];
            $last         = $this->lastNumber($departmentId, $direction, $year, true);
            $text         = NumberFormat::fill($letter['number_base'], $number, model(DepartmentSettingModel::class)->forDepartment($departmentId)['number_digits']);

            if ($this->inUse($departmentId, $direction, $text)) {
                throw new LetterConflict('App.letters.numberInUse');
            }

            if ($number > $last + 1 && ! $mayJump) {
                throw new LetterConflict('App.letters.numberJump');
            }

            // Automatic numbers go on from the highest one, also after a mistake is put right.
            if ($number > $last) {
                $this->setLastNumber($departmentId, $direction, $year, $number);
            } elseif ($old === $last) {
                $this->setLastNumber($departmentId, $direction, $year, max($number, $this->highestExcept($letter)));
            }

            $this->history($letter, $user, 'renumbered', $reason, [['field' => 'registration_no', 'old' => $letter['registration_no'], 'new' => $text]]);

            // A cancelled number this letter had taken over is free again.
            return ['registration_no' => $text, 'running_no' => $number, 'replaces_letter_id' => null]
                + ($letter['status'] === 'under_review' ? ['edited_in_review' => 1] : []);
        });
    }

    /**
     * Numbers may be ahead of the series, because a user can choose them.
     *
     * @param array<string, int|string> $settings
     *
     * @return array{text: string, number: int, base: string, year: int}
     */
    private function firstFree(int $departmentId, string $type, array $settings, int $number): array
    {
        do {
            $candidate = $this->build($departmentId, $type, $settings, $number++);
        } while ($this->inUse($departmentId, $type, $candidate['text']));

        return $candidate;
    }

    /**
     * @param array<string, int|string> $settings
     *
     * @return array{text: string, number: int, base: string, year: int}
     */
    private function build(int $departmentId, string $type, array $settings, int $number): array
    {
        $code = $this->db->table('departments')->where('id', $departmentId)->get()->getRowArray()['code'];
        $base = NumberFormat::base($settings["{$type}_format"], $code, (int) date('Y'));

        return [
            // Reference numbers are written without leading zeros, for example JTM.100-1/2.
            'text'   => NumberFormat::fill($base, $number, $type === 'reference' ? 1 : (int) $settings['number_digits']),
            'number' => $number,
            'base'   => $base,
            'year'   => $this->period($settings, $type),
        ];
    }

    /**
     * Cancelled letters count too; their numbers are only used again when someone chooses them.
     */
    private function inUse(int $departmentId, string $type, string $text): bool
    {
        $where = $type === 'reference' ? ['direction' => 'outgoing', 'reference_no' => $text] : ['registration_no' => $text];

        return $this->db->table('letters')->where($where + ['department_id' => $departmentId])->limit(1)->get()->getRowArray() !== null;
    }

    /**
     * @param array<string, mixed> $letter
     */
    private function highestExcept(array $letter): int
    {
        return (int) $this->db->table('letters')->selectMax('running_no')
            ->where(['department_id' => $letter['department_id'], 'direction' => $letter['direction'], 'number_year' => $letter['number_year'], 'id !=' => $letter['id']])
            ->get()->getRowArray()['running_no'];
    }

    /**
     * @param array<string, int|string> $settings
     */
    private function period(array $settings, string $type): int
    {
        return NumberFormat::period($settings["{$type}_format"], (bool) $settings['restart_yearly'], (int) date('Y'));
    }

    private function lastNumber(int $departmentId, string $type, int $year, bool $lock = false): int
    {
        $row = $this->db->query(
            'SELECT last_number FROM number_sequences WHERE department_id = ? AND direction = ? AND year = ?' . ($lock ? ' FOR UPDATE' : ''),
            [$departmentId, $type, $year],
        )->getRowArray();

        return (int) ($row['last_number'] ?? 0);
    }

    private function setLastNumber(int $departmentId, string $type, int $year, int $number): void
    {
        $this->db->query(
            'INSERT INTO number_sequences (department_id, direction, year, last_number) VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE last_number = VALUES(last_number)',
            [$departmentId, $type, $year, $number],
        );
    }
}
