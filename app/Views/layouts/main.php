<!DOCTYPE html>
<html lang="en">
<head>
    <?= $this->include('partials/head') ?>
</head>
<body>
    <a class="skip-link" href="#content">Skip to content</a>
    <?= $this->include('partials/sidebar') ?>
    <div class="backdrop" data-menu-close></div>
    <div class="page">
        <?= $this->include('partials/header') ?>
        <main id="content" class="content">
            <p class="notice"><strong>Template.</strong> All records and figures are sample data. Saving is not active yet.</p>
            <?= $this->renderSection('content') ?>
        </main>
        <?= $this->include('partials/footer') ?>
    </div>
    <div class="toast" role="status" data-toast hidden></div>
    <script src="<?= base_url('assets/js/app.js') ?>" defer></script>
</body>
</html>
