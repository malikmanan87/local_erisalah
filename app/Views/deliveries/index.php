<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="card card-table">
    <div class="card-header">
        <div>
            <h2><?= lang('App.letters.count', [count($deliveries)]) ?></h2>
            <p class="caption"><?= lang('App.letters.deliveriesHint') ?></p>
        </div>
    </div>
    <?php if ($deliveries === []): ?>
        <p class="empty"><?= lang('App.letters.noDeliveries') ?></p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table letter-table">
                <thead>
                    <tr>
                        <th><?= lang('App.letters.senderNo') ?></th>
                        <th><?= lang('App.letters.outgoing.partyDate') ?></th>
                        <th><?= lang('App.letters.incoming.party') ?></th>
                        <th><?= lang('App.letters.subject') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($deliveries as $delivery): ?>
                        <tr>
                            <td><a href="<?= site_url('incoming-letters/deliveries/' . $delivery['id']) ?>"><?= esc($delivery['registration_no']) ?></a><small class="sub"><?= esc($delivery['reference_no']) ?></small></td>
                            <td><?= esc(format_date($delivery['sent_date'])) ?></td>
                            <td><?= esc($delivery['sender_name']) ?></td>
                            <td class="wide"><?= esc($delivery['subject']) ?><div class="badges"><?= priority_badge($delivery['priority']) ?><?= $delivery['confidentiality'] === 'confidential' ? view('letters/confidential_badge') : '' ?></div></td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>
    <?php endif ?>
</section>
<?= $this->endSection() ?>
