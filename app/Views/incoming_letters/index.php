<?php
use App\Enums\Role;
use App\Models\LetterModel;
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<form class="card filters" method="get" action="<?= site_url('incoming-letters') ?>">
    <label><?= lang('App.common.search') ?>
        <input type="search" name="q" value="<?= esc($search, 'attr') ?>" placeholder="<?= esc(lang('App.letters.incoming.searchPlaceholder'), 'attr') ?>">
    </label>
    <label><?= lang('App.common.status') ?>
        <select name="status">
            <option value=""><?= lang('App.letters.allStatuses') ?></option>
            <?php foreach (LetterModel::INCOMING_STATUSES as $option): ?>
                <option value="<?= $option ?>" <?= $option === $status ? 'selected' : '' ?>><?= esc(status_label($option)) ?></option>
            <?php endforeach ?>
        </select>
    </label>
    <?php if (service('currentUser')->is(Role::Officer, Role::Viewer)): ?>
        <label class="choice"><input type="checkbox" name="mine" value="1" <?= $mine ? 'checked' : '' ?>> <?= lang('App.letters.myTasks') ?></label>
    <?php endif ?>
    <button class="button button-primary" type="submit"><?= lang('App.common.filter') ?></button>
    <?php if ($search !== '' || $status !== '' || $mine): ?>
        <a class="quiet-link" href="<?= site_url('incoming-letters') ?>"><?= lang('App.common.clear') ?></a>
    <?php endif ?>
</form>

<section class="card card-table">
    <div class="card-header">
        <h2><?= lang('App.letters.count', [$pager->getTotal()]) ?></h2>
        <?php if (service('currentUser')->is(Role::DepartmentAdmin)): ?>
            <a class="button button-primary" href="<?= site_url('incoming-letters/create') ?>"><?= icon('plus') ?> <?= lang('App.nav.registerNew') ?></a>
        <?php endif ?>
    </div>
    <?php if ($letters === []): ?>
        <p class="empty"><?= lang($search === '' && $status === '' && ! $mine ? 'App.letters.incoming.empty' : 'App.letters.none') ?></p>
    <?php else: ?>
        <?= view('incoming_letters/table', ['letters' => $letters]) ?>
        <?= view('partials/pages', ['pager' => $pager, 'keep' => ['q', 'status', 'mine']]) ?>
    <?php endif ?>
</section>
<?= $this->endSection() ?>
