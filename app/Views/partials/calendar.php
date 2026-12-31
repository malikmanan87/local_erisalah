<table class="calendar">
    <caption><?= esc(MONTHS_MS[(int) $today->format('n') - 1]) ?> <?= $today->format('Y') ?></caption>
    <thead>
        <tr><?php foreach (['Isn', 'Sel', 'Rab', 'Kha', 'Jum', 'Sab', 'Aha'] as $h): ?><th scope="col"><?= $h ?></th><?php endforeach ?></tr>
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
