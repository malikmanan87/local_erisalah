<?php

const MONTHS_MS = ['Januari', 'Februari', 'Mac', 'April', 'Mei', 'Jun', 'Julai', 'Ogos', 'September', 'Oktober', 'November', 'Disember'];

if (! function_exists('icon')) {
    function icon(string $name): string
    {
        return '<svg class="icon" aria-hidden="true"><use href="'
            . base_url('assets/img/icons.svg') . '#' . esc($name, 'attr') . '"></use></svg>';
    }
}

if (! function_exists('format_date_ms')) {
    function format_date_ms(string $date): string
    {
        if ($date === '') {
            return '-';
        }

        $d = new DateTimeImmutable($date);

        return $d->format('j') . ' ' . MONTHS_MS[(int) $d->format('n') - 1] . ' ' . $d->format('Y');
    }
}

if (! function_exists('status_label')) {
    function status_label(string $status): string
    {
        return [
            'new'         => 'Baharu',
            'in_progress' => 'Dalam tindakan',
            'completed'   => 'Selesai',
            'draft'       => 'Draf',
            'sent'        => 'Dihantar',
        ][$status] ?? $status;
    }
}

if (! function_exists('status_badge')) {
    function status_badge(string $status): string
    {
        $color = [
            'new'         => 'blue',
            'in_progress' => 'orange',
            'completed'   => 'green',
            'sent'        => 'green',
        ][$status] ?? 'gray';

        return '<span class="badge badge-' . $color . '">' . esc(status_label($status)) . '</span>';
    }
}

if (! function_exists('calendar_weeks')) {
    /**
     * Weeks start on Monday. A null value is an empty cell.
     *
     * @return list<list<int|null>>
     */
    function calendar_weeks(DateTimeImmutable $date): array
    {
        $first = $date->modify('first day of this month');
        $cells = array_merge(
            array_fill(0, (int) $first->format('N') - 1, null),
            range(1, (int) $date->format('t')),
        );

        while (count($cells) % 7 !== 0) {
            $cells[] = null;
        }

        return array_chunk($cells, 7);
    }
}
