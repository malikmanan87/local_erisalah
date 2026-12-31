<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="card card-table">
    <div class="card-header">
        <h2><?= lang('App.departments.title') ?></h2>
        <a class="button button-primary" href="<?= site_url('admin/departments/create') ?>"><?= icon('plus') ?> <?= lang('App.nav.registerNew') ?></a>
    </div>
    <?php if ($departments === []): ?>
        <p class="empty"><?= lang('App.departments.none') ?></p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th><?= lang('App.departments.code') ?></th>
                        <th><?= lang('App.departments.name') ?></th>
                        <th><?= lang('App.departments.activeUsers') ?></th>
                        <th><?= lang('App.departments.readiness') ?></th>
                        <th><?= lang('App.common.status') ?></th>
                        <th><?= lang('App.common.actions') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($departments as $d): ?>
                        <tr>
                            <td><?= esc($d['code']) ?></td>
                            <td class="wide"><?= esc($d['name']) ?></td>
                            <td><?= (int) $d['user_count'] ?></td>
                            <td><?php if ($d['is_active']): ?><span class="badge badge-<?= $d['is_ready'] ? 'green' : 'orange' ?>"><?= lang($d['is_ready'] ? 'App.departments.ready' : 'App.departments.notReady') ?></span><?php else: ?>-<?php endif ?></td>
                            <td><?= view('partials/active_badge', ['active' => (bool) $d['is_active']]) ?></td>
                            <td>
                                <div class="row-actions">
                                    <a href="<?= site_url("admin/departments/{$d['id']}/edit") ?>"><?= lang('App.common.edit') ?></a>
                                    <a href="<?= site_url("acting-heads?department={$d['id']}") ?>"><?= lang('App.acting.title') ?></a>
                                    <form method="post" action="<?= site_url("admin/departments/{$d['id']}/toggle") ?>">
                                        <?= csrf_field() ?>
                                        <button class="link-button" type="submit"><?= lang($d['is_active'] ? 'App.common.deactivate' : 'App.common.activate') ?></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>
    <?php endif ?>
</section>
<?= $this->endSection() ?>
