<?php
use App\Enums\Role;

$showDepartment = service('currentUser')->is(Role::SuperAdmin);
?>
<div class="table-wrap">
    <table class="table letter-table">
        <thead>
            <tr>
                <th><?= lang('App.letters.registrationNo') ?></th>
                <th><?= lang('App.letters.letterDate') ?></th>
                <th><?= lang('App.letters.outgoing.party') ?></th>
                <th><?= lang('App.letters.subject') ?></th>
                <?php if ($showDepartment): ?><th><?= lang('App.letters.department') ?></th><?php endif ?>
                <th><?= lang('App.common.status') ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($letters as $letter): ?>
                <tr>
                    <td><a href="<?= site_url('outgoing-letters/' . $letter['id']) ?>"><?= esc($letter['registration_no'] ?? lang('App.letters.noNumberYet')) ?></a><small class="sub"><?= esc($letter['reference_no']) ?></small></td>
                    <td><?= esc(format_date($letter['letter_date'])) ?></td>
                    <td class="wide"><?= esc(mb_strimwidth((string) $letter['recipients'], 0, 90, '…')) ?></td>
                    <td class="wide"><?= esc($letter['subject']) ?></td>
                    <?php if ($showDepartment): ?><td><?= esc($letter['department_code']) ?></td><?php endif ?>
                    <td><div class="badges"><?= status_badge($letter['status']) ?><?= $letter['has_rejection'] ? delivery_badge('rejected') : '' ?><?= priority_badge($letter['priority']) ?><?= $letter['confidentiality'] === 'confidential' ? view('letters/confidential_badge') : '' ?></div></td>
                </tr>
            <?php endforeach ?>
        </tbody>
    </table>
</div>
