<?php
$total = array_sum($status);
$circumference = 2 * M_PI * 60;
$gap = 3;
$offset = 0.0;
$colors = ['new' => 'blue', 'in_progress' => 'orange', 'completed' => 'green'];
?>
<div class="donut">
    <svg viewBox="0 0 170 170" role="img" aria-label="<?= esc(lang('App.dashboard.donutLabel', [$total]), 'attr') ?>">
        <g transform="rotate(-90 85 85)">
            <?php foreach (array_filter($status) as $key => $n): ?>
                <?php $length = $n / $total * $circumference; ?>
                <circle class="arc arc-<?= $colors[$key] ?>" cx="85" cy="85" r="60"
                    stroke-dasharray="<?= round($length - $gap, 2) ?> <?= round($circumference - $length + $gap, 2) ?>"
                    stroke-dashoffset="<?= round(-$offset, 2) ?>"><title><?= esc(status_label($key)) ?>: <?= $n ?></title></circle>
                <?php $offset += $length; ?>
            <?php endforeach ?>
        </g>
        <text class="donut-total" x="85" y="88" text-anchor="middle"><?= $total ?></text>
        <text class="axis" x="85" y="106" text-anchor="middle"><?= lang('App.dashboard.letters') ?></text>
    </svg>
    <ul class="donut-list">
        <?php foreach ($status as $key => $n): ?>
            <li>
                <span class="swatch swatch-<?= $colors[$key] ?>"></span>
                <span><?= esc(status_label($key)) ?><strong><?= $n ?> <small><?= round($n / $total * 100) ?>%</small></strong></span>
            </li>
        <?php endforeach ?>
    </ul>
</div>
