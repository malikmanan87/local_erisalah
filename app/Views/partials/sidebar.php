<?php
use App\Enums\Role;

$path = trim(uri_string(), '/');
$menu = [
    'incoming-letters' => ['incoming', lang('App.letters.incoming.plural'), lang('App.nav.allLetters')],
    'outgoing-letters' => ['outgoing', lang('App.letters.outgoing.plural'), lang('App.nav.allLetters')],
];

$canCreate = [
    'incoming-letters' => service('currentUser')->is(Role::DepartmentAdmin),
    'outgoing-letters' => service('currentUser')->is(Role::DepartmentAdmin, Role::Officer),
];

if (service('currentUser')->is(Role::SuperAdmin)) {
    $menu['admin/departments'] = ['building', lang('App.nav.departments'), lang('App.nav.departments')];
}

if (service('currentUser')->is(Role::SuperAdmin, Role::DepartmentAdmin)) {
    $menu['admin/users'] = ['users', lang('App.nav.users'), lang('App.nav.users')];
}
?>
<aside class="sidebar" id="sidebar">
    <a class="brand" href="<?= site_url('/') ?>">
        <?= brand_mark() ?><span class="label">eRisalah</span>
    </a>
    <nav aria-label="<?= esc(lang('App.nav.main'), 'attr') ?>">
        <a class="nav-item <?= $path === '' ? 'active' : '' ?>" href="<?= site_url('/') ?>" title="<?= esc(lang('App.nav.dashboard'), 'attr') ?>">
            <span class="menu-icon"><?= icon('dashboard') ?></span><span class="label"><?= lang('App.nav.dashboard') ?></span>
        </a>
        <?php foreach ($menu as $base => [$iconName, $label, $listLabel]): ?>
            <?php $active = str_starts_with($path, $base); ?>
            <a class="nav-item <?= $active ? 'active' : '' ?>" href="<?= site_url($base) ?>" title="<?= esc($label, 'attr') ?>">
                <span class="menu-icon"><?= icon($iconName) ?></span><span class="label"><?= esc($label) ?></span>
            </a>
            <?php if ($active): ?>
                <div class="submenu">
                    <a href="<?= site_url($base) ?>" <?= $path === $base ? 'aria-current="page"' : '' ?>><?= esc($listLabel) ?></a>
                    <?php if ($base === 'incoming-letters' && $canCreate[$base]): ?>
                        <a href="<?= site_url('incoming-letters/deliveries') ?>" <?= str_starts_with($path, 'incoming-letters/deliveries') ? 'aria-current="page"' : '' ?>><?= lang('App.letters.deliveries') ?></a>
                    <?php endif ?>
                    <?php if ($canCreate[$base] ?? true): ?>
                        <a href="<?= site_url($base . '/create') ?>" <?= $path === $base . '/create' ? 'aria-current="page"' : '' ?>><?= lang($base === 'outgoing-letters' ? 'App.nav.newDraft' : 'App.nav.registerNew') ?></a>
                    <?php endif ?>
                </div>
            <?php endif ?>
        <?php endforeach ?>
        <?php if (service('currentUser')->is(Role::SuperAdmin, Role::DepartmentAdmin, Role::DepartmentHead)): ?>
            <a class="nav-item <?= $path === 'reports' ? 'active' : '' ?>" href="<?= site_url('reports') ?>" title="<?= esc(lang('App.reports.title'), 'attr') ?>">
                <span class="menu-icon"><?= icon('report') ?></span><span class="label"><?= lang('App.reports.title') ?></span>
            </a>
        <?php endif ?>
        <?php if (service('currentUser')->get()['role'] === Role::DepartmentHead->value): ?>
            <a class="nav-item <?= $path === 'acting-heads' ? 'active' : '' ?>" href="<?= site_url('acting-heads') ?>" title="<?= esc(lang('App.acting.title'), 'attr') ?>">
                <span class="menu-icon"><?= icon('users') ?></span><span class="label"><?= lang('App.acting.title') ?></span>
            </a>
        <?php endif ?>
        <?php if (service('currentUser')->is(Role::SuperAdmin, Role::DepartmentAdmin)): ?>
            <?php $settingsPath = service('currentUser')->is(Role::SuperAdmin) ? 'admin/settings' : 'settings'; ?>
            <a class="nav-item <?= $path === $settingsPath ? 'active' : '' ?>" href="<?= site_url($settingsPath) ?>" title="<?= esc(lang('App.nav.settings'), 'attr') ?>">
                <span class="menu-icon"><?= icon('settings') ?></span><span class="label"><?= lang('App.nav.settings') ?></span>
            </a>
        <?php endif ?>
    </nav>
    <p class="sidebar-footer label"><?= lang('App.tagline') ?></p>
</aside>
