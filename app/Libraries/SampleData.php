<?php

namespace App\Libraries;

/**
 * Made-up records for the template pages only.
 * To be replaced by Models once the table structure is agreed (Phase 3).
 */
class SampleData
{
    public const CATEGORIES = ['information', 'action', 'invitation', 'complaint', 'other'];
    public const STATUSES   = [
        'incoming' => ['new', 'in_progress', 'completed'],
        'outgoing' => ['draft', 'sent'],
    ];

    /**
     * @return list<array<string, int|string>>
     */
    public function letters(string $type): array
    {
        $columns = ['id', 'reference_no', 'date', 'correspondent', 'subject', 'department', 'category', 'due_date', 'status'];

        $rows = $type === 'incoming' ? [
            [8, 'SAMPLE/IN/2026/008', '2026-12-30', 'Sample Department A', 'Invitation to coordination meeting no. 1/2027', 'Administration', 'invitation', '2027-01-06', 'new'],
            [7, 'SAMPLE/IN/2026/007', '2026-12-29', 'Sample Company Sdn. Bhd.', 'Quotation for office equipment maintenance', 'Finance', 'other', '2027-01-08', 'new'],
            [6, 'SAMPLE/IN/2026/006', '2026-12-28', 'Sample District Office', 'Request for feedback on the annual report', 'Planning', 'action', '2026-12-31', 'in_progress'],
            [5, 'SAMPLE/IN/2026/005', '2026-12-23', 'Sample University', 'Request for a study visit', 'Corporate Affairs', 'action', '2027-01-04', 'in_progress'],
            [4, 'SAMPLE/IN/2026/004', '2026-12-21', 'Sample Department B', 'Circular on records management guidelines', 'Administration', 'information', '2026-12-28', 'completed'],
            [3, 'SAMPLE/IN/2026/003', '2026-12-17', 'Sample Association', 'Request to use the hall', 'Administration', 'action', '2026-12-24', 'completed'],
        ] : [
            [5, 'SAMPLE/OUT/2026/005', '2026-12-30', 'Sample University', 'Reply to the study visit request', 'Corporate Affairs', 'information', '', 'draft'],
            [4, 'SAMPLE/OUT/2026/004', '2026-12-28', 'Sample Department B', 'Confirmation of guidelines received', 'Administration', 'information', '', 'sent'],
            [3, 'SAMPLE/OUT/2026/003', '2026-12-24', 'Sample Association', 'Approval to use the hall', 'Administration', 'information', '', 'sent'],
            [2, 'SAMPLE/OUT/2026/002', '2026-12-18', 'Sample Company Sdn. Bhd.', 'Invitation to quote', 'Finance', 'other', '', 'sent'],
        ];

        return array_map(static fn (array $row): array => array_combine($columns, $row), $rows);
    }

    /**
     * @return list<array<string, int|string>>
     */
    public function search(string $type, string $search = '', string $status = ''): array
    {
        return array_values(array_filter($this->letters($type), static function (array $letter) use ($search, $status): bool {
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
    public function find(string $type, int $id): ?array
    {
        foreach ($this->letters($type) as $letter) {
            if ($letter['id'] === $id) {
                return $letter;
            }
        }

        return null;
    }

    /**
     * @return array{incoming: list<int>, outgoing: list<int>}
     */
    public function monthlyTotals(): array
    {
        return [
            'incoming' => [42, 38, 51, 47, 55, 49, 61, 58, 64, 59, 66, 53],
            'outgoing' => [31, 29, 36, 40, 38, 35, 44, 41, 47, 45, 50, 39],
        ];
    }

    /**
     * Adds up to the last incoming month in monthlyTotals().
     *
     * @return array<string, int>
     */
    public function statusTotals(): array
    {
        return ['new' => 12, 'in_progress' => 18, 'completed' => 23];
    }
}
