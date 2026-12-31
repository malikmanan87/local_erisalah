<div class="table-wrap">
    <table class="table letter-table">
        <thead>
            <tr>
                <th><?= lang('App.letters.referenceNo') ?></th>
                <th><?= lang('App.letters.date') ?></th>
                <th><?= lang("App.letters.{$type}.party") ?></th>
                <th><?= lang('App.letters.subject') ?></th>
                <th><?= lang('App.letters.department') ?></th>
                <th><?= lang('App.common.status') ?></th>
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
