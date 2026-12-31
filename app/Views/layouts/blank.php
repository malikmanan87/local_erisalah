<!DOCTYPE html>
<html lang="<?= service('request')->getLocale() ?>">
<head>
    <?= $this->include('partials/head') ?>
</head>
<body class="blank-page">
    <main id="content">
        <?= $this->renderSection('content') ?>
        <?= $this->include('partials/language_switch') ?>
    </main>
    <?= $this->include('partials/toast') ?>
    <script src="<?= base_url('assets/js/app.js') ?>" defer></script>
</body>
</html>
