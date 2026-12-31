<?php

namespace App\Controllers;

use App\Libraries\SampleData;
use CodeIgniter\Exceptions\PageNotFoundException;

/**
 * Template pages for outgoing letters. $type is set in Routes.
 */
class Letters extends BaseController
{
    public function index(string $type): string
    {
        $search = $this->queryText('q');
        $status = $this->queryText('status');

        if (! in_array($status, SampleData::STATUSES, true)) {
            $status = '';
        }

        return view('letters/index', [
            'title'         => $this->title($type),
            'type'          => $type,
            'letters'       => (new SampleData())->search($search, $status),
            'search'        => $search,
            'status'        => $status,
            'statusOptions' => SampleData::STATUSES,
        ]);
    }

    public function create(string $type): string
    {
        return view('letters/form', [
            'title' => lang("App.letters.{$type}.register"),
            'type'  => $type,
        ]);
    }

    public function show(string $type, string $id): string
    {
        $letter = (new SampleData())->find((int) $id);

        if ($letter === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return view('letters/show', [
            'title'  => lang("App.letters.{$type}.details"),
            'type'   => $type,
            'letter' => $letter,
        ]);
    }

    private function title(string $type): string
    {
        return lang("App.letters.{$type}.plural");
    }
}
