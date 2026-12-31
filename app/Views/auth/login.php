<?= $this->extend('layouts/blank') ?>

<?= $this->section('content') ?>
<form class="card login-card" method="post" action="<?= site_url('login') ?>">
    <?= csrf_field() ?>
    <div class="brand brand-blue"><?= icon('logo') ?><span>eRisalah</span></div>
    <h1><?= lang('App.auth.heading') ?></h1>
    <?= $this->include('partials/alerts') ?>
    <label><?= lang('App.users.username') ?><input type="text" name="username" value="<?= esc(session('username') ?? '', 'attr') ?>" maxlength="50" autocapitalize="none" spellcheck="false" autocomplete="username" required autofocus></label>
    <label><?= lang('App.auth.password') ?><input type="password" name="password" autocomplete="current-password" required></label>
    <button class="button button-primary" type="submit"><?= lang('App.auth.submit') ?></button>
</form>
<?php if ($demoAccounts !== []): ?><?= $this->include('auth/demo_accounts') ?><?php endif ?>
<?= $this->endSection() ?>
