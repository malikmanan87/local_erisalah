<?php $isIncoming = $type === 'incoming'; ?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<form class="card form" method="post" data-template-form>
    <?= csrf_field() ?>
    <h2>Maklumat surat</h2>
    <p class="caption">Medan bertanda * wajib diisi.</p>
    <div class="field-grid">
        <label>No. rujukan surat *<input type="text" name="reference_no" maxlength="100" required></label>
        <label>Kategori
            <select name="category">
                <option value="">Pilih kategori</option>
                <?php foreach (['Edaran', 'Jemputan', 'Kelulusan', 'Maklum balas', 'Permohonan', 'Sebut harga'] as $k): ?>
                    <option><?= esc($k) ?></option>
                <?php endforeach ?>
            </select>
        </label>
        <label>Tarikh surat *<input type="date" name="letter_date" required></label>
        <label><?= $isIncoming ? 'Tarikh terima' : 'Tarikh hantar' ?> *<input type="date" name="<?= $isIncoming ? 'received_date' : 'sent_date' ?>" required></label>
        <label><?= $isIncoming ? 'Pengirim' : 'Penerima' ?> *<input type="text" name="correspondent" maxlength="150" required></label>
        <label><?= $isIncoming ? 'Bahagian yang mengambil tindakan' : 'Bahagian yang menghantar' ?> *
            <select name="department" required>
                <option value="">Pilih bahagian</option>
                <?php foreach (['Kewangan', 'Korporat', 'Pentadbiran', 'Perancangan'] as $b): ?>
                    <option><?= esc($b) ?></option>
                <?php endforeach ?>
            </select>
        </label>
        <label class="full">Perkara *<input type="text" name="subject" maxlength="255" required></label>
        <?php if ($isIncoming): ?>
            <label>Tarikh akhir tindakan<input type="date" name="due_date"></label>
        <?php endif ?>
        <label>Salinan surat (PDF)<input type="file" name="attachment" accept="application/pdf"></label>
        <label class="full">Catatan<textarea name="notes" rows="4"></textarea></label>
    </div>
    <div class="form-actions">
        <button class="button button-primary" type="submit">Simpan</button>
        <a class="quiet-link" href="<?= site_url($type . '-letters') ?>">Batal</a>
    </div>
</form>
<?= $this->endSection() ?>
