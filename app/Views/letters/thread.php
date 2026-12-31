<?php if (count($thread) > 1): ?>
    <section class="card card-table follow-up">
        <div class="card-header"><h2><?= lang('App.letters.thread') ?></h2></div>
        <div class="table-wrap">
            <table class="table letter-table">
                <thead>
                    <tr>
                        <th><?= lang('App.letters.registrationNo') ?></th>
                        <th><?= lang('App.letters.threadDate') ?></th>
                        <th><?= lang('App.letters.threadParty') ?></th>
                        <th><?= lang('App.letters.subject') ?></th>
                        <th><?= lang('App.common.status') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($thread as $item): ?>
                        <?php $number = esc($item['registration_no'] ?? lang('App.letters.noNumberYet')); ?>
                        <tr>
                            <td><?php if ((int) $item['id'] === (int) $letter['id']): ?><strong aria-current="page"><?= $number ?></strong><?php else: ?><a href="<?= site_url("{$item['direction']}-letters/{$item['id']}") ?>"><?= $number ?></a><?php endif ?><small class="sub"><?= lang('App.dashboard.' . $item['direction']) ?></small></td>
                            <td><?= esc(format_date($item['received_date'] ?? $item['sent_date'] ?? $item['letter_date'])) ?></td>
                            <td><?= esc($item['party']) ?></td>
                            <td class="wide"><?= esc($item['subject']) ?></td>
                            <td><div class="badges"><?= status_badge($item['status']) ?><?= $item['confidentiality'] === 'confidential' ? view('letters/confidential_badge') : '' ?></div></td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif ?>
