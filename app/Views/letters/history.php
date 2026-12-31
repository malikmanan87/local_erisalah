<?php
$labels = [
    'reference_no'    => 'App.letters.referenceNo',
    'letter_date'     => 'App.letters.letterDate',
    'received_date'   => 'App.letters.incoming.partyDate',
    'sender_name'     => 'App.letters.incoming.party',
    'subject'         => 'App.letters.subject',
    'category'        => 'App.letters.category',
    'priority'        => 'App.letters.priority',
    'confidentiality' => 'App.letters.confidentiality',
    'attachment'      => 'App.letters.attachment',
    'officers'        => 'App.letters.officers',
    'people'          => 'App.letters.people',
    'due_date'        => 'App.letters.dueDate',
    'assignment_status' => 'App.common.status',
    'registration_no' => 'App.letters.registrationNo',
    'recipients'      => 'App.letters.outgoing.party',
    'sent_date'       => 'App.letters.outgoing.partyDate',
    'sent_method'     => 'App.letters.sentMethod',
];
$groups = ['category' => 'categories', 'priority' => 'priorities', 'confidentiality' => 'confidentialities', 'assignment_status' => 'statuses', 'sent_method' => 'sentMethods'];
$text   = static function (string $field, ?string $value) use ($groups): string {
    if ($value === null) {
        return '';
    }

    if (isset($groups[$field])) {
        return lang("App.{$groups[$field]}.{$value}");
    }

    return str_ends_with($field, '_date') ? format_date($value) : $value;
};
?>
<?php if ($history !== []): ?>
    <section class="card follow-up history-card">
        <h2><?= lang('App.letters.history') ?></h2>
        <ol class="history">
            <?php foreach ($history as $entry): ?>
                <li>
                    <p><strong><?= lang('App.history.' . $entry['action']) ?></strong> <small><?= esc($entry['user_name']) ?><?= $entry['acting'] ? ' (' . lang('App.acting.role') . ')' : '' ?>, <?= esc(format_date($entry['created_at'])) ?> <?= esc(substr($entry['created_at'], 11, 5)) ?></small></p>
                    <?php if ($entry['note'] !== null): ?><p><?= nl2br(esc($entry['note'])) ?></p><?php endif ?>
                    <?php if ($entry['changes'] !== []): ?>
                        <ul>
                            <?php foreach ($entry['changes'] as $change): ?>
                                <li><?= lang($labels[$change['field']]) ?>: <?php if ($change['old'] !== null): ?><del><?= esc($text($change['field'], $change['old'])) ?></del> → <?php endif ?><?= $change['new'] === null ? '-' : esc($text($change['field'], $change['new'])) ?></li>
                            <?php endforeach ?>
                        </ul>
                    <?php endif ?>
                </li>
            <?php endforeach ?>
        </ol>
    </section>
<?php endif ?>
