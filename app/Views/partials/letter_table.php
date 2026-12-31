<div class="table-wrap">
    <table class="table letter-table">
        <thead>
            <tr>
                <th>No. rujukan</th>
                <th>Tarikh</th>
                <th><?= $type === 'incoming' ? 'Pengirim' : 'Penerima' ?></th>
                <th>Perkara</th>
                <th>Bahagian</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($letters as $s): ?>
                <tr>
                    <td><a href="<?= site_url($type . '-letters/' . $s['id']) ?>"><?= esc($s['reference_no']) ?></a></td>
                    <td><?= esc(format_date_ms($s['date'])) ?></td>
                    <td><?= esc($s['correspondent']) ?></td>
                    <td class="wide"><?= esc($s['subject']) ?></td>
                    <td><?= esc($s['department']) ?></td>
                    <td><?= status_badge($s['status']) ?></td>
                </tr>
            <?php endforeach ?>
        </tbody>
    </table>
</div>
