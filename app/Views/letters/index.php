<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?= $this->include('partials/template_notice') ?>
<form class="card filters" method="get" action="<?= site_url($type . '-letters') ?>">
    <label><?= lang('App.common.search') ?>
        <input type="search" name="q" value="<?= esc($search, 'attr') ?>" placeholder="<?= esc(lang("App.letters.{$type}.searchPlaceholder"), 'attr') ?>">
    </label>
    <label><?= lang('App.common.status') ?>
        <select name="status">
            <option value=""><?= lang('App.letters.allStatuses') ?></option>
            <?php foreach ($statusOptions as $p): ?>
                <option value="<?= esc($p, 'attr') ?>" <?= $p === $status ? 'selected' : '' ?>><?= esc(status_label($p)) ?></option>
            <?php endforeach ?>
        </select>
    </label>
    <button class="button button-primary" type="submit"><?= lang('App.common.filter') ?></button>
    <?php if ($search !== '' || $status !== ''): ?>
        <a class="quiet-link" href="<?= site_url($type . '-letters') ?>"><?= lang('App.common.clear') ?></a>
    <?php endif ?>
</form>

<section class="card card-table">
    <div class="card-header">
        <h2><?= lang('App.letters.count', [count($letters)]) ?></h2>
        <a class="button button-primary" href="<?= site_url($type . '-letters/create') ?>"><?= icon('plus') ?> <?= lang('App.nav.registerNew') ?></a>
    </div>
    <?php if ($letters === []): ?>
        <p class="empty"><?= lang('App.letters.none') ?></p>
    <?php else: ?>
        <?= $this->include('partials/letter_table') ?>
    <?php endif ?>
</section>
<?= $this->endSection() ?>
