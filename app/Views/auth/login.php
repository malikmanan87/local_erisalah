<?= $this->extend('layouts/blank') ?>

<?= $this->section('content') ?>
<form class="card login-card" method="post" data-template-form>
    <?= csrf_field() ?>
    <div class="brand brand-blue"><?= icon('logo') ?><span>eRisalah</span></div>
    <h1>Log in to your account</h1>
    <label>Email<input type="email" name="email" autocomplete="username" required></label>
    <label>Password<input type="password" name="password" autocomplete="current-password" required></label>
    <button class="button button-primary" type="submit">Log in</button>
    <a class="quiet-link" href="<?= site_url('/') ?>">View the dashboard template</a>
</form>
<?= $this->endSection() ?>
