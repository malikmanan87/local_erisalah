<!DOCTYPE html>
<html lang="en">
<head>
    <?= $this->include('partials/head') ?>
</head>
<body class="blank-page">
    <main id="content">
        <?= $this->renderSection('content') ?>
    </main>
    <div class="toast" role="status" data-toast hidden></div>
    <script src="<?= base_url('assets/js/app.js') ?>" defer></script>
</body>
</html>
