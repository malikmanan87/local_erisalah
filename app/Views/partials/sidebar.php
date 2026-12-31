<?php
$path = trim(uri_string(), '/');
$menu = ['incoming' => 'Surat Masuk', 'outgoing' => 'Surat Keluar'];
?>
<aside class="sidebar" id="sidebar">
    <a class="brand" href="<?= site_url('/') ?>" aria-label="eRisalah, papan pemuka">
        <?= icon('logo') ?><span class="label">eRisalah</span>
    </a>
    <nav aria-label="Menu utama">
        <a class="nav-item <?= $path === '' ? 'active' : '' ?>" href="<?= site_url('/') ?>" title="Papan Pemuka">
            <span class="menu-icon"><?= icon('dashboard') ?></span><span class="label">Papan Pemuka</span>
        </a>
        <?php foreach ($menu as $key => $label): ?>
            <?php $base = $key . '-letters'; $active = str_starts_with($path, $base); ?>
            <a class="nav-item <?= $active ? 'active' : '' ?>" href="<?= site_url($base) ?>" title="<?= esc($label, 'attr') ?>">
                <span class="menu-icon"><?= icon($key) ?></span><span class="label"><?= esc($label) ?></span>
            </a>
            <?php if ($active): ?>
                <div class="submenu">
                    <a href="<?= site_url($base) ?>" <?= $path === $base ? 'aria-current="page"' : '' ?>>Senarai</a>
                    <a href="<?= site_url($base . '/create') ?>" <?= $path === $base . '/create' ? 'aria-current="page"' : '' ?>>Daftar baharu</a>
                </div>
            <?php endif ?>
        <?php endforeach ?>
    </nav>
    <p class="sidebar-footer label">Sistem Rekod Surat Masuk dan Keluar</p>
</aside>
