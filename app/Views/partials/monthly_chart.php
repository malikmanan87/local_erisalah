<?php
// Plot area in viewBox coordinates.
[$left, $right, $top, $bottom, $max] = [36, 640, 16, 250, 80];

$x = static fn (int $i): float => round($left + $i * ($right - $left) / 11, 1);
$y = static fn (int $n): float => round($bottom - $n * ($bottom - $top) / $max, 1);

$series = ['incoming' => 'Incoming letters', 'outgoing' => 'Outgoing letters'];
$points = static fn (array $values): string => implode(' ', array_map(
    static fn (int $i, int $n): string => $x($i) . ',' . $y($n),
    array_keys($values),
    $values,
));
?>
<ul class="legend">
    <?php foreach ($series as $key => $label): ?>
        <li><span class="legend-key legend-key-<?= $key ?>"></span><?= esc($label) ?></li>
    <?php endforeach ?>
</ul>
<div class="chart" data-chart data-left="<?= $left ?>" data-right="<?= $right ?>">
    <svg viewBox="0 0 730 285" role="img" aria-label="Line chart of incoming and outgoing letters per month">
        <?php for ($n = 0; $n <= $max; $n += 20): ?>
            <line class="grid-line" x1="<?= $left ?>" x2="<?= $right ?>" y1="<?= $y($n) ?>" y2="<?= $y($n) ?>"/>
            <text class="axis" x="<?= $left - 10 ?>" y="<?= $y($n) + 4 ?>" text-anchor="end"><?= $n ?></text>
        <?php endfor ?>
        <?php foreach (MONTHS as $i => $month): ?>
            <text class="axis" x="<?= $x($i) ?>" y="272" text-anchor="middle"><?= esc(mb_substr($month, 0, 3)) ?></text>
        <?php endforeach ?>
        <line class="crosshair" y1="<?= $top ?>" y2="<?= $bottom ?>" data-crosshair hidden/>
        <?php foreach ($series as $key => $label): ?>
            <polyline class="line line-<?= $key ?>" points="<?= $points($monthly[$key]) ?>"/>
            <?php foreach ($monthly[$key] as $i => $n): ?>
                <circle class="dot-<?= $key ?>" cx="<?= $x($i) ?>" cy="<?= $y($n) ?>" r="4"/>
            <?php endforeach ?>
            <text class="series-label" x="<?= $right + 12 ?>" y="<?= $y($monthly[$key][11]) + 4 ?>"><?= $key === 'incoming' ? 'Incoming' : 'Outgoing' ?> <?= $monthly[$key][11] ?></text>
        <?php endforeach ?>
    </svg>
    <div class="tooltip" data-tooltip hidden></div>
</div>
<details class="chart-table">
    <summary>View as table</summary>
    <div class="table-wrap">
        <table class="table" data-chart-table>
            <thead><tr><th>Month</th><th>Incoming letters</th><th>Outgoing letters</th></tr></thead>
            <tbody>
                <?php foreach (MONTHS as $i => $month): ?>
                    <tr><td><?= esc($month) ?></td><td><?= $monthly['incoming'][$i] ?></td><td><?= $monthly['outgoing'][$i] ?></td></tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>
</details>
