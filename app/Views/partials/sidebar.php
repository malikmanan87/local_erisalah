<?php
$path = trim(uri_string(), '/');
$menu = ['incoming' => 'Incoming Letters', 'outgoing' => 'Outgoing Letters'];
?>
<aside class="sidebar" id="sidebar">
    <a class="brand" href="<?= site_url('/') ?>" aria-label="eRisalah, dashboard">
        <?= icon('logo') ?><span class="label">eRisalah</span>
    </a>
    <nav aria-label="Main menu">
        <a class="nav-item <?= $path === '' ? 'active' : '' ?>" href="<?= site_url('/') ?>" title="Dashboard">
            <span class="menu-icon"><?= icon('dashboard') ?></span><span class="label">Dashboard</span>
        </a>
        <?php foreach ($menu as $key => $label): ?>
            <?php $base = $key . '-letters'; $active = str_starts_with($path, $base); ?>
            <a class="nav-item <?= $active ? 'active' : '' ?>" href="<?= site_url($base) ?>" title="<?= esc($label, 'attr') ?>">
                <span class="menu-icon"><?= icon($key) ?></span><span class="label"><?= esc($label) ?></span>
            </a>
            <?php if ($active): ?>
                <div class="submenu">
                    <a href="<?= site_url($base) ?>" <?= $path === $base ? 'aria-current="page"' : '' ?>>All letters</a>
                    <a href="<?= site_url($base . '/create') ?>" <?= $path === $base . '/create' ? 'aria-current="page"' : '' ?>>Register new</a>
                </div>
            <?php endif ?>
        <?php endforeach ?>
    </nav>
    <p class="sidebar-footer label">Incoming and Outgoing Letter Records</p>
</aside>
