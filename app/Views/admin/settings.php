<?php $value = static fn (string $name): string => esc((string) old($name, (string) $settings[$name], false), 'attr'); ?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<form class="card form" method="post" action="<?= site_url('admin/settings') ?>" enctype="multipart/form-data" data-number-settings data-code="ABC" data-year="<?= date('Y') ?>" data-submit-once>
    <?= csrf_field() ?>
    <h2><?= lang('App.system.organization') ?></h2>
    <div class="field-grid">
        <label class="full"><?= lang('App.system.name') ?><input type="text" name="organization_name" value="<?= $value('organization_name') ?>" maxlength="150"><small><?= lang('App.system.nameHint') ?></small></label>
        <div class="full logo-field">
            <?php if ($settings['logo_file'] !== ''): ?>
                <img class="logo-preview" src="<?= site_url('logo/' . $settings['logo_file']) ?>" alt="<?= esc(lang('App.system.currentLogo'), 'attr') ?>">
            <?php endif ?>
            <label><?= lang('App.system.logo') ?><input type="file" name="logo" accept="image/png,image/jpeg" data-max-bytes="<?= \App\Libraries\LogoFile::MAX_BYTES ?>" data-too-large="<?= esc(lang('App.system.logoTooLarge'), 'attr') ?>"><small><?= lang('App.system.logoHint') ?></small></label>
            <?php if ($settings['logo_file'] !== ''): ?>
                <label class="choice"><input type="checkbox" name="remove_logo" value="1"> <?= lang('App.system.removeLogo') ?></label>
            <?php endif ?>
        </div>
    </div>
    <h2 class="form-heading"><?= lang('App.system.general') ?></h2>
    <div class="field-grid">
        <label><?= lang('App.system.defaultLanguage') ?> *
            <select name="default_locale">
                <?php foreach (['en' => 'English', 'ms' => 'Bahasa Melayu'] as $locale => $name): ?><option value="<?= $locale ?>" lang="<?= $locale ?>" <?= $value('default_locale') === $locale ? 'selected' : '' ?>><?= $name ?></option><?php endforeach ?>
            </select>
            <small><?= lang('App.system.languageHint') ?></small>
        </label>
        <label><?= lang('App.system.maxFile') ?> *<input type="number" name="max_file_mb" value="<?= esc((string) min((int) old('max_file_mb', $settings['max_file_mb'], false), $maxFileMb), 'attr') ?>" min="1" max="<?= $maxFileMb ?>" required><small><?= lang('App.system.maxFileHint', [$maxFileMb]) ?></small></label>
    </div>
    <h2 class="form-heading"><?= lang('App.system.newDepartments') ?></h2>
    <p class="caption"><?= lang('App.system.newDepartmentsHint') ?></p>
    <?= view('settings/fields', ['settings' => $settings, 'next' => null, 'code' => 'ABC']) ?>
    <div class="form-actions"><button class="button button-primary" type="submit"><?= lang('App.common.save') ?></button></div>
</form>
<?= $this->endSection() ?>
