<?php
$account = service('currentUser')->get();
$unread  = model(\App\Models\NotificationModel::class)->countUnread($account);
?>
<header class="header">
    <button class="icon-button menu-toggle" type="button" data-menu-toggle aria-controls="sidebar" aria-label="<?= esc(lang('App.nav.toggleMenu'), 'attr') ?>">
        <?= icon('menu') ?>
    </button>
    <h1><?= esc($title) ?></h1>
    <form class="search" action="<?= site_url('incoming-letters') ?>" method="get" role="search">
        <input type="search" name="q" placeholder="<?= esc(lang('App.nav.searchIncoming'), 'attr') ?>" aria-label="<?= esc(lang('App.nav.searchIncoming'), 'attr') ?>">
        <button type="submit" aria-label="<?= esc(lang('App.common.search'), 'attr') ?>"><?= icon('search') ?></button>
    </form>
    <?= $this->include('partials/language_switch') ?>
    <a class="icon-button bell" href="<?= site_url('notifications') ?>" aria-label="<?= esc(lang('App.notifications.bell', [$unread]), 'attr') ?>">
        <?= icon('bell') ?><?php if ($unread > 0): ?><span class="count" aria-hidden="true"><?= $unread > 99 ? '99+' : $unread ?></span><?php endif ?>
    </a>
    <details class="account">
        <summary>
            <span class="avatar" aria-hidden="true"><?= esc(mb_strtoupper(mb_substr($account['name'], 0, 1))) ?></span><?php if ($unread > 0): ?><span class="dot" aria-hidden="true"></span><?php endif ?>
            <span class="account-text"><?= esc($account['name']) ?><small><?= esc(lang(service('currentUser')->isActing() ? 'App.acting.role' : 'App.roles.' . $account['role'])) ?><?= $account['department_code'] ? ', ' . esc($account['department_code']) : '' ?></small></span>
        </summary>
        <div class="account-menu">
            <a href="<?= site_url('notifications') ?>"><?= lang('App.notifications.title') ?><?= $unread > 0 ? " ({$unread})" : '' ?></a>
            <a href="<?= site_url('password') ?>"><?= lang('App.nav.changePassword') ?></a>
            <form method="post" action="<?= site_url('logout') ?>">
                <?= csrf_field() ?>
                <button type="submit"><?= lang('App.nav.logout') ?></button>
            </form>
        </div>
    </details>
</header>
