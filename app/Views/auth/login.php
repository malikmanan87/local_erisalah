<?= $this->extend('layouts/blank') ?>

<?= $this->section('content') ?>
<form class="card login-card" method="post" data-template-form>
    <?= csrf_field() ?>
    <div class="brand brand-blue"><?= icon('logo') ?><span>eRisalah</span></div>
    <h1>Log masuk ke akaun anda</h1>
    <label>E-mel<input type="email" name="email" autocomplete="username" required></label>
    <label>Kata laluan<input type="password" name="password" autocomplete="current-password" required></label>
    <button class="button button-primary" type="submit">Log masuk</button>
    <a class="quiet-link" href="<?= site_url('/') ?>">Lihat templat papan pemuka</a>
</form>
<?= $this->endSection() ?>
