<?php
// Plot area in viewBox coordinates.
[$left, $right, $top, $bottom, $max] = [36, 615, 16, 250, chart_max(max([...$monthly['incoming'], ...$monthly['outgoing']]))];
// Months that have not started yet have no value.
$last = count($monthly['incoming']) - 1;

$x = static fn (int $i): float => round($left + $i * ($right - $left) / 11, 1);
$y = static fn (int $n): float => round($bottom - $n * ($bottom - $top) / $max, 1);

$labelY = [
    'incoming' => $y($monthly['incoming'][$last]) + 4,
    'outgoing' => $y($monthly['outgoing'][$last]) + 4,
];

// Keep the two end labels apart when the values are close.
if (abs($labelY['incoming'] - $labelY['outgoing']) < 16) {
    $upper          = $labelY['incoming'] <= $labelY['outgoing'] ? 'incoming' : 'outgoing';
    $lower          = $upper === 'incoming' ? 'outgoing' : 'incoming';
    $labelY[$upper] = $labelY[$lower] - 16;
}

$series = ['incoming' => lang('App.letters.incoming.plural'), 'outgoing' => lang('App.letters.outgoing.plural')];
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
<div class="chart" data-chart data-incoming="<?= esc(lang('App.dashboard.incoming'), 'attr') ?>" data-outgoing="<?= esc(lang('App.dashboard.outgoing'), 'attr') ?>" data-left="<?= $left ?>" data-right="<?= $right ?>">
    <svg viewBox="0 0 730 285" role="img" aria-label="<?= esc(lang('App.dashboard.chartLabel'), 'attr') ?>">
        <?php for ($n = 0; $n <= $max; $n += intdiv($max, 4)): ?>
            <line class="grid-line" x1="<?= $left ?>" x2="<?= $right ?>" y1="<?= $y($n) ?>" y2="<?= $y($n) ?>"/>
            <text class="axis" x="<?= $left - 10 ?>" y="<?= $y($n) + 4 ?>" text-anchor="end"><?= $n ?></text>
        <?php endfor ?>
        <?php foreach (range(0, 11) as $i): ?>
            <text class="axis" x="<?= $x($i) ?>" y="272" text-anchor="middle"><?= esc(mb_substr(month_name($i + 1), 0, 3)) ?></text>
        <?php endforeach ?>
        <line class="crosshair" y1="<?= $top ?>" y2="<?= $bottom ?>" data-crosshair hidden/>
        <?php foreach ($series as $key => $label): ?>
            <polyline class="line line-<?= $key ?>" points="<?= $points($monthly[$key]) ?>"/>
            <?php foreach ($monthly[$key] as $i => $n): ?>
                <circle class="dot-<?= $key ?>" cx="<?= $x($i) ?>" cy="<?= $y($n) ?>" r="4"/>
            <?php endforeach ?>
            <text class="series-label" x="<?= $x($last) + 12 ?>" y="<?= $labelY[$key] ?>"><?= lang('App.dashboard.' . $key) ?> <?= $monthly[$key][$last] ?></text>
        <?php endforeach ?>
    </svg>
    <div class="tooltip" data-tooltip hidden></div>
</div>
<details class="chart-table">
    <summary><?= lang('App.dashboard.viewTable') ?></summary>
    <div class="table-wrap">
        <table class="table" data-chart-table>
            <thead><tr><th><?= lang('App.dashboard.month') ?></th><th><?= esc($series['incoming']) ?></th><th><?= esc($series['outgoing']) ?></th></tr></thead>
            <tbody>
                <?php foreach (range(0, 11) as $i): ?>
                    <tr><td><?= esc(month_name($i + 1)) ?></td><td><?= $monthly['incoming'][$i] ?? '-' ?></td><td><?= $monthly['outgoing'][$i] ?? '-' ?></td></tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>
</details>
