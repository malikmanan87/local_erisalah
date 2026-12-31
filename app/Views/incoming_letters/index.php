<?php use App\Enums\Role; ?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?= view('letters/filters', ['filters' => $filters]) ?>

<section class="card card-table">
    <div class="card-header">
        <h2><?= lang('App.letters.count', [$pager->getTotal()]) ?></h2>
        <?= view('letters/list_actions', [
            'filters'     => $filters,
            'letters'     => $letters,
            'createLabel' => service('currentUser')->is(Role::DepartmentAdmin) ? lang('App.nav.registerNew') : null,
        ]) ?>
    </div>
    <?php if ($letters === []): ?>
        <p class="empty"><?= lang(array_filter($filters['values']) === [] ? 'App.letters.incoming.empty' : 'App.letters.none') ?></p>
    <?php else: ?>
        <?= view('incoming_letters/table', ['letters' => $letters]) ?>
        <?= view('partials/pages', ['pager' => $pager, 'keep' => array_keys($filters['values'])]) ?>
    <?php endif ?>
</section>
<?= $this->endSection() ?>
