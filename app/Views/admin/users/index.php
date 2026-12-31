<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php if ($temporary = session('temporaryPassword')): ?>
    <section class="card secret" role="status">
        <h2><?= lang('App.users.temporaryTitle', [esc($temporary['username'])]) ?></h2>
        <p><code><?= esc($temporary['password']) ?></code></p>
        <p class="caption"><?= lang('App.users.temporaryNote') ?></p>
    </section>
<?php endif ?>

<form class="card filters" method="get" action="<?= site_url('admin/users') ?>">
    <label><?= lang('App.common.search') ?>
        <input type="search" name="q" value="<?= esc($search, 'attr') ?>" placeholder="<?= esc(lang('App.users.searchPlaceholder'), 'attr') ?>">
    </label>
    <button class="button button-primary" type="submit"><?= lang('App.common.filter') ?></button>
    <?php if ($search !== ''): ?><a class="quiet-link" href="<?= site_url('admin/users') ?>"><?= lang('App.common.clear') ?></a><?php endif ?>
</form>

<section class="card card-table">
    <div class="card-header">
        <h2><?= lang('App.users.title') ?></h2>
        <a class="button button-primary" href="<?= site_url('admin/users/create') ?>"><?= icon('plus') ?> <?= lang('App.nav.registerNew') ?></a>
    </div>
    <?php if ($users === []): ?>
        <p class="empty"><?= lang('App.users.none') ?></p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table letter-table">
                <thead>
                    <tr>
                        <th><?= lang('App.users.name') ?></th>
                        <th><?= lang('App.users.role') ?></th>
                        <?php if ($showDepartment): ?><th><?= lang('App.users.department') ?></th><?php endif ?>
                        <th><?= lang('App.users.lastLogin') ?></th>
                        <th><?= lang('App.common.status') ?></th>
                        <th><?= lang('App.common.actions') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <?php $isSelf = (int) $user['id'] === service('currentUser')->id(); ?>
                        <tr>
                            <td><?= esc($user['name']) ?><small class="sub"><?= esc($user['username']) ?></small></td>
                            <td><?= lang('App.roles.' . $user['role']) ?><?php if ($user['acts_as_head']): ?><small class="sub"><?= lang('App.acting.managedBySuperAdmin') ?></small><?php endif ?></td>
                            <?php if ($showDepartment): ?><td><?= esc($user['department_code'] ?? '-') ?></td><?php endif ?>
                            <td><?= $user['last_login_at'] ? esc(format_date($user['last_login_at'])) : lang('App.users.never') ?></td>
                            <td><?= view('partials/active_badge', ['active' => (bool) $user['is_active']]) ?></td>
                            <td>
                                <?php if (! $user['can_manage']): ?>-<?php else: ?><div class="row-actions">
                                    <a href="<?= site_url("admin/users/{$user['id']}/edit") ?>"><?= lang('App.common.edit') ?></a>
                                    <?php if (! $isSelf): ?>
                                        <form method="post" action="<?= site_url("admin/users/{$user['id']}/reset-password") ?>" data-confirm="<?= esc(lang('App.users.confirmReset', [$user['name']]), 'attr') ?>">
                                            <?= csrf_field() ?>
                                            <button class="link-button" type="submit"><?= lang('App.users.resetPassword') ?></button>
                                        </form>
                                        <form method="post" action="<?= site_url("admin/users/{$user['id']}/toggle") ?>">
                                            <?= csrf_field() ?>
                                            <button class="link-button" type="submit"><?= lang($user['is_active'] ? 'App.common.deactivate' : 'App.common.activate') ?></button>
                                        </form>
                                    <?php endif ?>
                                </div><?php endif ?>
                            </td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>
        <?= view('partials/pages', ['pager' => $pager, 'keep' => ['q']]) ?>
    <?php endif ?>
</section>
<?= $this->endSection() ?>
