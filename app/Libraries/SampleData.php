<?php

namespace App\Libraries;

/**
 * Made-up outgoing letters for the template pages only.
 * To be replaced by LetterModel when outgoing letters are built.
 */
class SampleData
{
    public const STATUSES = ['draft', 'sent'];

    /**
     * @return list<array<string, int|string>>
     */
    public function letters(): array
    {
        $columns = ['id', 'reference_no', 'date', 'correspondent', 'subject', 'department', 'category', 'status'];

        $rows = [
            [5, 'SAMPLE/OUT/2026/005', '2026-12-30', 'Sample University', 'Reply to the study visit request', 'Corporate Affairs', 'information', 'draft'],
            [4, 'SAMPLE/OUT/2026/004', '2026-12-28', 'Sample Department B', 'Confirmation of guidelines received', 'Administration', 'information', 'sent'],
            [3, 'SAMPLE/OUT/2026/003', '2026-12-24', 'Sample Association', 'Approval to use the hall', 'Administration', 'information', 'sent'],
            [2, 'SAMPLE/OUT/2026/002', '2026-12-18', 'Sample Company Sdn. Bhd.', 'Invitation to quote', 'Finance', 'other', 'sent'],
        ];

        return array_map(static fn (array $row): array => array_combine($columns, $row), $rows);
    }

    /**
     * @return list<array<string, int|string>>
     */
    public function search(string $search = '', string $status = ''): array
    {
        return array_values(array_filter($this->letters(), static function (array $letter) use ($search, $status): bool {
            if ($status !== '' && $letter['status'] !== $status) {
                return false;
            }

            return $search === ''
                || mb_stripos($letter['reference_no'] . ' ' . $letter['correspondent'] . ' ' . $letter['subject'], $search) !== false;
        }));
    }

    /**
     * @return array<string, int|string>|null
     */
    public function find(int $id): ?array
    {
        foreach ($this->letters() as $letter) {
            if ($letter['id'] === $id) {
                return $letter;
            }
        }

        return null;
    }
}
