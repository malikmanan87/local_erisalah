<div class="table-wrap">
    <table class="table letter-table">
        <thead>
            <tr>
                <th>Reference no.</th>
                <th>Date</th>
                <th><?= $type === 'incoming' ? 'Sender' : 'Recipient' ?></th>
                <th>Subject</th>
                <th>Department</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($letters as $s): ?>
                <tr>
                    <td><a href="<?= site_url($type . '-letters/' . $s['id']) ?>"><?= esc($s['reference_no']) ?></a></td>
                    <td><?= esc(format_date($s['date'])) ?></td>
                    <td><?= esc($s['correspondent']) ?></td>
                    <td class="wide"><?= esc($s['subject']) ?></td>
                    <td><?= esc($s['department']) ?></td>
                    <td><?= status_badge($s['status']) ?></td>
                </tr>
            <?php endforeach ?>
        </tbody>
    </table>
</div>
