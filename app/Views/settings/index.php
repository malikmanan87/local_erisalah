<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<form class="card form" method="post" action="<?= site_url('settings') ?>" data-number-settings data-code="<?= esc($department['code'], 'attr') ?>" data-year="<?= date('Y') ?>" data-submit-once>
    <?= csrf_field() ?>
    <h2><?= lang('App.settings.numbers') ?></h2>
    <p class="caption"><?= esc($department['name']) ?>. <?= lang('App.settings.newOnly') ?></p>
    <?= view('settings/fields', ['settings' => $settings, 'next' => $next, 'code' => $department['code']]) ?>
    <div class="form-actions"><button class="button button-primary" type="submit"><?= lang('App.common.save') ?></button></div>
</form>
<?= $this->endSection() ?>
