<?php

namespace App\Controllers;

use App\Libraries\SampleData;
use CodeIgniter\Exceptions\PageNotFoundException;

/**
 * Incoming and outgoing letters share the same views. $type is set in Routes.
 */
class Letters extends BaseController
{
    public function index(string $type): string
    {
        $search = $this->queryText('q');
        $status = $this->queryText('status');

        if (! in_array($status, SampleData::STATUSES[$type], true)) {
            $status = '';
        }

        return view('letters/index', [
            'title'         => $this->title($type),
            'type'          => $type,
            'letters'       => (new SampleData())->search($type, $search, $status),
            'search'        => $search,
            'status'        => $status,
            'statusOptions' => SampleData::STATUSES[$type],
        ]);
    }

    public function create(string $type): string
    {
        return view('letters/form', [
            'title' => 'Daftar ' . $this->title($type),
            'type'  => $type,
        ]);
    }

    public function show(string $type, string $id): string
    {
        $letter = (new SampleData())->find($type, (int) $id);

        if ($letter === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return view('letters/show', [
            'title'  => 'Butiran ' . $this->title($type),
            'type'   => $type,
            'letter' => $letter,
        ]);
    }

    private function title(string $type): string
    {
        return $type === 'incoming' ? 'Surat Masuk' : 'Surat Keluar';
    }

    private function queryText(string $name): string
    {
        $value = $this->request->getGet($name);

        return is_string($value) ? trim($value) : '';
    }
}
