<?php

namespace App\Controllers;

use App\Libraries\SampleData;
use DateTimeImmutable;

class Dashboard extends BaseController
{
    public function index(): string
    {
        $data     = new SampleData();
        $incoming = $data->letters('incoming');
        $actions  = array_values(array_filter($incoming, static fn (array $letter): bool => $letter['status'] !== 'completed'));

        usort($actions, static fn (array $a, array $b): int => $a['due_date'] <=> $b['due_date']);

        return view('dashboard/index', [
            'title'   => lang('App.nav.dashboard'),
            'recent'  => array_slice($incoming, 0, 5),
            'actions' => array_slice($actions, 0, 3),
            'monthly' => $data->monthlyTotals(),
            'status'  => $data->statusTotals(),
            'today'   => new DateTimeImmutable('today'),
        ]);
    }
}
