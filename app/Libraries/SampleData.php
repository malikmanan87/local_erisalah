<?php

namespace App\Libraries;

/**
 * Made-up records for the template pages only.
 * To be replaced by Models once the table structure is agreed (Phase 3).
 */
class SampleData
{
    public const STATUSES = [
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
            [8, 'CONTOH/M/2026/008', '2026-12-30', 'Jabatan Contoh A', 'Jemputan mesyuarat penyelarasan bil. 1/2027', 'Pentadbiran', 'Jemputan', '2027-01-06', 'new'],
            [7, 'CONTOH/M/2026/007', '2026-12-29', 'Syarikat Contoh Sdn. Bhd.', 'Sebut harga penyelenggaraan peralatan pejabat', 'Kewangan', 'Sebut harga', '2027-01-08', 'new'],
            [6, 'CONTOH/M/2026/006', '2026-12-28', 'Pejabat Contoh Daerah', 'Permohonan maklum balas laporan tahunan', 'Perancangan', 'Maklum balas', '2026-12-31', 'in_progress'],
            [5, 'CONTOH/M/2026/005', '2026-12-23', 'Universiti Contoh', 'Permohonan lawatan sambil belajar', 'Korporat', 'Permohonan', '2027-01-04', 'in_progress'],
            [4, 'CONTOH/M/2026/004', '2026-12-21', 'Jabatan Contoh B', 'Edaran garis panduan pengurusan rekod', 'Pentadbiran', 'Edaran', '2026-12-28', 'completed'],
            [3, 'CONTOH/M/2026/003', '2026-12-17', 'Persatuan Contoh', 'Permohonan penggunaan dewan', 'Pentadbiran', 'Permohonan', '2026-12-24', 'completed'],
        ] : [
            [5, 'CONTOH/K/2026/005', '2026-12-30', 'Universiti Contoh', 'Maklum balas permohonan lawatan', 'Korporat', 'Maklum balas', '', 'draft'],
            [4, 'CONTOH/K/2026/004', '2026-12-28', 'Jabatan Contoh B', 'Pengesahan penerimaan garis panduan', 'Pentadbiran', 'Maklum balas', '', 'sent'],
            [3, 'CONTOH/K/2026/003', '2026-12-24', 'Persatuan Contoh', 'Kelulusan penggunaan dewan', 'Pentadbiran', 'Kelulusan', '', 'sent'],
            [2, 'CONTOH/K/2026/002', '2026-12-18', 'Syarikat Contoh Sdn. Bhd.', 'Pelawaan sebut harga', 'Kewangan', 'Sebut harga', '', 'sent'],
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
