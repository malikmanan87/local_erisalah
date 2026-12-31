<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= esc($title) ?> | eRisalah</title>
<link rel="icon" type="image/svg+xml" href="<?= base_url('assets/img/logo.svg') ?>">
<?php // Fetched with the page itself, so text is first drawn in the right font. ?>
<?php foreach ([400, 500, 600] as $weight): ?>
<link rel="preload" as="font" type="font/woff2" href="<?= base_url("assets/fonts/poppins-{$weight}.woff2") ?>" crossorigin>
<?php endforeach ?>
<link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>">
