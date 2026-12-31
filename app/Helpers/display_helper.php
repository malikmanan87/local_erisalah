<?php

if (! function_exists('icon')) {
    function icon(string $name): string
    {
        return '<svg class="icon" aria-hidden="true"><use href="'
            . base_url('assets/img/icons.svg') . '#' . esc($name, 'attr') . '"></use></svg>';
    }
}

if (! function_exists('brand_mark')) {
    /**
     * The organization's logo, or the eRisalah one when there is none.
     */
    function brand_mark(): string
    {
        $logo = service('systemSettings')->get('logo_file');

        return $logo === '' ? icon('logo') : '<img class="brand-logo" src="' . site_url('logo/' . $logo) . '" alt="">';
    }
}

if (! function_exists('month_name')) {
    function month_name(int $month): string
    {
        return lang('App.months.' . $month);
    }
}

if (! function_exists('format_date')) {
    function format_date(string $date): string
    {
        if ($date === '') {
            return '-';
        }

        $d = new DateTimeImmutable($date);

        return $d->format('j') . ' ' . month_name((int) $d->format('n')) . ' ' . $d->format('Y');
    }
}

if (! function_exists('status_label')) {
    function status_label(string $status): string
    {
        return lang('App.statuses.' . $status);
    }
}

if (! function_exists('status_badge')) {
    function status_badge(string $status): string
    {
        $color = [
            'new'            => 'blue',
            'under_review'   => 'orange',
            'returned'       => 'red',
            'distributed'    => 'orange',
            'in_progress'    => 'orange',
            'awaiting_reply' => 'orange',
            'completed'      => 'green',
            'pending_approval' => 'orange',
            'approved'       => 'blue',
            'sent'           => 'green',
        ][$status] ?? 'gray';

        return '<span class="badge badge-' . $color . '">' . esc(status_label($status)) . '</span>';
    }
}

if (! function_exists('delivery_badge')) {
    /**
     * How far a letter has come in the department it was sent to.
     */
    function delivery_badge(string $state): string
    {
        $color = ['received' => 'blue', 'completed' => 'green', 'rejected' => 'red'][$state] ?? 'gray';

        return '<span class="badge badge-' . $color . '">' . esc(lang('App.deliveryStates.' . $state)) . '</span>';
    }
}

if (! function_exists('priority_badge')) {
    /**
     * Empty for normal letters, so that only those needing attention stand out.
     */
    function priority_badge(string $priority): string
    {
        if ($priority === 'normal') {
            return '';
        }

        return '<span class="badge badge-' . ($priority === 'immediate' ? 'red' : 'orange') . '">'
            . esc(lang('App.priorities.' . $priority)) . '</span>';
    }
}

if (! function_exists('overdue_badge')) {
    /**
     * $dueDate is null when nothing is left to do.
     */
    function overdue_badge(?string $dueDate): string
    {
        return $dueDate !== null && $dueDate < date('Y-m-d')
            ? '<span class="badge badge-red">' . esc(lang('App.letters.overdue')) . '</span>'
            : '';
    }
}

if (! function_exists('chart_max')) {
    /**
     * Top of a chart axis that divides into four round steps.
     */
    function chart_max(int $highest): int
    {
        for ($size = 1; ; $size *= 10) {
            foreach ([1, 2, 5] as $step) {
                if ($step * $size * 4 >= $highest) {
                    return $step * $size * 4;
                }
            }
        }
    }
}

if (! function_exists('calendar_weeks')) {
    /**
     * Weeks start on Sunday. A null value is an empty cell.
     *
     * @return list<list<int|null>>
     */
    function calendar_weeks(DateTimeImmutable $date): array
    {
        $first = $date->modify('first day of this month');
        $cells = array_merge(
            array_fill(0, (int) $first->format('w'), null),
            range(1, (int) $date->format('t')),
        );

        while (count($cells) % 7 !== 0) {
            $cells[] = null;
        }

        return array_chunk($cells, 7);
    }
}
