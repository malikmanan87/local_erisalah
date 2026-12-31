<table class="calendar">
    <caption><?= esc(month_name((int) $today->format('n'))) ?> <?= $today->format('Y') ?></caption>
    <thead>
        <tr><?php foreach (range(0, 6) as $weekday): ?><th scope="col"><?= lang('App.weekdays.' . $weekday) ?></th><?php endforeach ?></tr>
    </thead>
    <tbody>
        <?php foreach (calendar_weeks($today) as $week): ?>
            <tr>
                <?php foreach ($week as $day): ?>
                    <td><?php if ($day !== null): ?><span <?= $day === (int) $today->format('j') ? 'class="today" aria-current="date"' : '' ?>><?= $day ?></span><?php endif ?></td>
                <?php endforeach ?>
            </tr>
        <?php endforeach ?>
    </tbody>
</table>
