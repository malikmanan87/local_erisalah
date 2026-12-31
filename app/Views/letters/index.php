<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<form class="card filters" method="get" action="<?= site_url($type . '-letters') ?>">
    <label>Carian
        <input type="search" name="q" value="<?= esc($search, 'attr') ?>" placeholder="No. rujukan, <?= $type === 'incoming' ? 'pengirim' : 'penerima' ?> atau perkara">
    </label>
    <label>Status
        <select name="status">
            <option value="">Semua status</option>
            <?php foreach ($statusOptions as $p): ?>
                <option value="<?= esc($p, 'attr') ?>" <?= $p === $status ? 'selected' : '' ?>><?= esc(status_label($p)) ?></option>
            <?php endforeach ?>
        </select>
    </label>
    <button class="button button-primary" type="submit">Tapis</button>
    <?php if ($search !== '' || $status !== ''): ?>
        <a class="quiet-link" href="<?= site_url($type . '-letters') ?>">Kosongkan</a>
    <?php endif ?>
</form>

<section class="card card-table">
    <div class="card-header">
        <h2><?= count($letters) ?> surat</h2>
        <a class="button button-primary" href="<?= site_url($type . '-letters/create') ?>"><?= icon('plus') ?> Daftar baharu</a>
    </div>
    <?php if ($letters === []): ?>
        <p class="empty">Tiada surat yang sepadan. Cuba ubah carian atau status.</p>
    <?php else: ?>
        <?= $this->include('partials/letter_table') ?>
    <?php endif ?>
</section>
<?= $this->endSection() ?>
