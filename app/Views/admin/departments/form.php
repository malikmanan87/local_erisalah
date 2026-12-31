<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<form class="card form form-narrow" method="post" action="<?= site_url('admin/departments' . ($department === null ? '' : '/' . $department['id'])) ?>">
    <?= csrf_field() ?>
    <p class="caption"><?= lang('App.common.required') ?></p>
    <div class="field-stack">
        <label><?= lang('App.departments.code') ?> *<input type="text" name="code" value="<?= esc(old('code', $department['code'] ?? '', false), 'attr') ?>" minlength="2" maxlength="10" required><small><?= lang('App.departments.codeHint') ?></small></label>
        <label><?= lang('App.departments.name') ?> *<input type="text" name="name" value="<?= esc(old('name', $department['name'] ?? '', false), 'attr') ?>" maxlength="150" required></label>
    </div>
    <div class="form-actions">
        <button class="button button-primary" type="submit"><?= lang('App.common.save') ?></button>
        <a class="quiet-link" href="<?= site_url('admin/departments') ?>"><?= lang('App.common.cancel') ?></a>
    </div>
</form>
<?= $this->endSection() ?>
