<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<form class="card form form-narrow" method="post" action="<?= site_url('password') ?>">
    <?= csrf_field() ?>
    <?php if ($forced): ?><p><?= lang('App.auth.forced') ?></p><?php endif ?>
    <div class="field-stack">
        <label><?= lang('App.auth.currentPassword') ?><input type="password" name="current_password" autocomplete="current-password" required></label>
        <label><?= lang('App.auth.newPassword') ?><input type="password" name="new_password" minlength="10" maxlength="72" autocomplete="new-password" required><small><?= lang('App.auth.passwordHint') ?></small></label>
        <label><?= lang('App.auth.confirmPassword') ?><input type="password" name="confirm_password" autocomplete="new-password" required></label>
    </div>
    <div class="form-actions"><button class="button button-primary" type="submit"><?= lang('App.common.save') ?></button></div>
</form>
<?= $this->endSection() ?>
