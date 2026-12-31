<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<form class="card filters" method="get" action="<?= site_url($type . '-letters') ?>">
    <label>Search
        <input type="search" name="q" value="<?= esc($search, 'attr') ?>" placeholder="Reference no., <?= $type === 'incoming' ? 'sender' : 'recipient' ?> or subject">
    </label>
    <label>Status
        <select name="status">
            <option value="">All statuses</option>
            <?php foreach ($statusOptions as $p): ?>
                <option value="<?= esc($p, 'attr') ?>" <?= $p === $status ? 'selected' : '' ?>><?= esc(status_label($p)) ?></option>
            <?php endforeach ?>
        </select>
    </label>
    <button class="button button-primary" type="submit">Filter</button>
    <?php if ($search !== '' || $status !== ''): ?>
        <a class="quiet-link" href="<?= site_url($type . '-letters') ?>">Clear</a>
    <?php endif ?>
</form>

<section class="card card-table">
    <div class="card-header">
        <h2><?= count($letters) ?> <?= count($letters) === 1 ? 'letter' : 'letters' ?></h2>
        <a class="button button-primary" href="<?= site_url($type . '-letters/create') ?>"><?= icon('plus') ?> Register new</a>
    </div>
    <?php if ($letters === []): ?>
        <p class="empty">No matching letters. Try a different search or status.</p>
    <?php else: ?>
        <?= $this->include('partials/letter_table') ?>
    <?php endif ?>
</section>
<?= $this->endSection() ?>
