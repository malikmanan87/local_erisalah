<header class="header">
    <button class="icon-button menu-toggle" type="button" data-menu-toggle aria-controls="sidebar" aria-label="Buka atau tutup menu">
        <?= icon('menu') ?>
    </button>
    <h1><?= esc($title) ?></h1>
    <form class="search" action="<?= site_url('incoming-letters') ?>" method="get" role="search">
        <input type="search" name="q" placeholder="Cari surat masuk..." aria-label="Cari surat masuk">
        <button type="submit" aria-label="Cari"><?= icon('search') ?></button>
    </form>
    <a class="icon-button bell" href="<?= site_url('incoming-letters?status=new') ?>" aria-label="Lihat surat masuk baharu">
        <?= icon('bell') ?><span class="dot"></span>
    </a>
    <a class="button button-primary button-register" href="<?= site_url('incoming-letters/create') ?>" aria-label="Daftar surat masuk">
        <?= icon('plus') ?><span>Daftar surat</span>
    </a>
    <a class="icon-button" href="<?= site_url('login') ?>" aria-label="Log keluar" title="Log keluar"><?= icon('logout') ?></a>
</header>
