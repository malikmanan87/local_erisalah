<?php

namespace App\Controllers;

use App\Libraries\Spreadsheet;
use CodeIgniter\HTTP\ResponseInterface;

trait SendsSpreadsheet
{
    /**
     * @param array<string, array{widths: list<int>, rows: list<list<mixed>>}> $sheets See Spreadsheet::build()
     */
    private function sendSpreadsheet(string $title, array $sheets): ResponseInterface
    {
        $name = trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', $title), '-') . '-' . date('Y-m-d') . '.xlsx';

        return $this->response
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', "attachment; filename=\"{$name}\"")
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Cache-Control', 'no-store')
            ->setBody(Spreadsheet::build($sheets));
    }
}
