<!DOCTYPE html>
<html lang="<?= service('request')->getLocale() ?>">
<head>
    <?= $this->include('partials/head') ?>
</head>
<body>
    <a class="skip-link" href="#content"><?= lang('App.nav.skip') ?></a>
    <?= $this->include('partials/sidebar') ?>
    <div class="backdrop" data-menu-close></div>
    <div class="page">
        <?= $this->include('partials/header') ?>
        <main id="content" class="content">
            <?= $this->include('partials/alerts') ?>
            <?= $this->renderSection('content') ?>
        </main>
        <?= $this->include('partials/footer') ?>
    </div>
    <?= $this->include('partials/toast') ?>
    <?= $this->include('partials/pdf_viewer') ?>
    <script src="<?= base_url('assets/js/app.js') ?>" defer></script>
</body>
</html>
