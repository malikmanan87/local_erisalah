<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="card">
    <h2><?= lang('App.errors.forbidden') ?></h2>
    <p><a href="<?= site_url('/') ?>"><?= lang('App.errors.toDashboard') ?></a></p>
</section>
<?= $this->endSection() ?>
