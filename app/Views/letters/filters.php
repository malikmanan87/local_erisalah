<?php
use App\Models\LetterModel;

[$direction, $values] = [$filters['direction'], $filters['values']];

$incoming = $direction === 'incoming';
$statuses = $incoming ? LetterModel::INCOMING_STATUSES : LetterModel::OUTGOING_STATUSES;
$mayMine  = service('currentUser')->is(...($incoming ? [\App\Enums\Role::Officer, \App\Enums\Role::Viewer] : [\App\Enums\Role::Officer]));
$more     = array_filter(array_diff_key($values, ['q' => true, 'status' => true, 'mine' => true]));
$selects  = [
    'category' => [lang('App.letters.category'), array_combine(LetterModel::CATEGORIES, array_map(static fn (string $key): string => lang('App.categories.' . $key), LetterModel::CATEGORIES))],
    'priority' => [lang('App.letters.priority'), array_combine(LetterModel::PRIORITIES, array_map(static fn (string $key): string => lang('App.priorities.' . $key), LetterModel::PRIORITIES))],
];

if ($filters['people'] !== []) {
    $selects['person'] = [lang($incoming ? 'App.letters.assignedPerson' : 'App.letters.preparedBy'), $filters['people']];
}

if ($filters['departments'] !== []) {
    $selects['department'] = [lang('App.letters.department'), $filters['departments']];
}
?>
<form class="card filters" method="get" action="<?= site_url($direction . '-letters') ?>">
    <label><?= lang('App.common.search') ?>
        <input type="search" name="q" value="<?= esc($values['q'], 'attr') ?>" placeholder="<?= esc(lang("App.letters.{$direction}.searchPlaceholder"), 'attr') ?>">
    </label>
    <label><?= lang('App.common.status') ?>
        <select name="status">
            <option value=""><?= lang('App.letters.allStatuses') ?></option>
            <?php foreach ($statuses as $option): ?>
                <option value="<?= $option ?>" <?= $option === $values['status'] ? 'selected' : '' ?>><?= esc(status_label($option)) ?></option>
            <?php endforeach ?>
        </select>
    </label>
    <?php if ($mayMine): ?>
        <label class="choice"><input type="checkbox" name="mine" value="1" <?= $values['mine'] === '1' ? 'checked' : '' ?>> <?= lang($incoming ? 'App.letters.myTasks' : 'App.letters.outgoing.mine') ?></label>
    <?php endif ?>
    <button class="button button-primary" type="submit"><?= lang('App.common.filter') ?></button>
    <?php if (array_filter($values) !== []): ?>
        <a class="quiet-link" href="<?= site_url($direction . '-letters') ?>"><?= lang('App.common.clear') ?></a>
    <?php endif ?>
    <details class="more-filters" <?= $more === [] ? '' : 'open' ?>>
        <summary><?= lang('App.letters.moreFilters') ?></summary>
        <div>
            <label><?= lang($incoming ? 'App.letters.receivedFrom' : 'App.letters.datedFrom') ?><input type="date" name="from" value="<?= $values['from'] ?>"></label>
            <label><?= lang('App.letters.until') ?><input type="date" name="to" value="<?= $values['to'] ?>"></label>
            <?php foreach ($selects as $name => [$label, $options]): ?>
                <label><?= esc($label) ?>
                    <select name="<?= $name ?>">
                        <option value=""><?= lang('App.letters.any') ?></option>
                        <?php foreach ($options as $value => $text): ?>
                            <option value="<?= $value ?>" <?= (string) $value === $values[$name] ? 'selected' : '' ?>><?= esc($text) ?></option>
                        <?php endforeach ?>
                    </select>
                </label>
            <?php endforeach ?>
            <?php if ($incoming): ?>
                <label class="choice"><input type="checkbox" name="overdue" value="1" <?= $values['overdue'] === '1' ? 'checked' : '' ?>> <?= lang('App.letters.overdueOnly') ?></label>
            <?php endif ?>
        </div>
    </details>
</form>
