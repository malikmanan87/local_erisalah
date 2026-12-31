<?php

namespace App\Controllers;

use App\Enums\Role;
use App\Models\AuditLogModel;
use App\Models\LetterModel;
use CodeIgniter\HTTP\ResponseInterface;
use DateTimeImmutable;

/**
 * The letters of a list, with the filters in use, as an Excel file.
 */
class LetterExports extends BaseController
{
    use ReadsLetterFilters;
    use SendsSpreadsheet;

    private const MAX_ROWS = 5000;

    public function incoming(): ResponseInterface
    {
        // Who handles a letter is not shown to everyone who may read it.
        $officers = service('currentUser')->is(Role::DepartmentAdmin, Role::DepartmentHead);

        return $this->export('incoming', $officers, static fn (array $letter): array => [
            [lang('App.letters.registrationNo'), 24, $letter['registration_no']],
            [lang('App.letters.referenceNo'), 24, $letter['reference_no']],
            [lang('App.letters.letterDate'), 14, new DateTimeImmutable($letter['letter_date'])],
            [lang('App.letters.incoming.partyDate'), 14, new DateTimeImmutable($letter['received_date'])],
            [lang('App.letters.incoming.party'), 32, $letter['sender_name']],
            [lang('App.letters.subject'), 50, $letter['subject']],
            ...self::kind($letter),
            ...($officers ? [[lang('App.letters.officers'), 32, $letter['officers']]] : []),
            [lang('App.letters.dueDate'), 18, $letter['due_date'] === null ? null : new DateTimeImmutable($letter['due_date'])],
            [lang('App.letters.department'), 12, $letter['department_code']],
        ]);
    }

    public function outgoing(): ResponseInterface
    {
        return $this->export('outgoing', false, static fn (array $letter): array => [
            [lang('App.letters.registrationNo'), 24, $letter['registration_no']],
            [lang('App.letters.referenceNo'), 24, $letter['reference_no']],
            [lang('App.letters.letterDate'), 14, new DateTimeImmutable($letter['letter_date'])],
            [lang('App.letters.outgoing.partyDate'), 14, $letter['sent_date'] === null ? null : new DateTimeImmutable($letter['sent_date'])],
            [lang('App.letters.outgoing.party'), 40, $letter['recipients']],
            [lang('App.letters.subject'), 50, $letter['subject']],
            ...self::kind($letter),
            [lang('App.letters.sentMethod'), 20, $letter['sent_method'] === null ? null : lang('App.sentMethods.' . $letter['sent_method'])],
            [lang('App.letters.preparedBy'), 28, $letter['created_by_name']],
            [lang('App.letters.department'), 12, $letter['department_code']],
        ]);
    }

    /**
     * @param callable(array<string, mixed>): list<array{string, int, mixed}> $columns Heading, width and value of each column
     */
    private function export(string $direction, bool $withOfficers, callable $columns): ResponseInterface
    {
        $values = $this->letterFilters($direction)['values'];
        $model  = model(LetterModel::class)->withLongLists()->withCreator();

        if ($withOfficers) {
            $model->withOfficers();
        }

        $letters = $this->filteredLetters($model, $direction, $values)->orderBy('letters.id')->findAll(self::MAX_ROWS + 1);

        // A file that silently leaves letters out would be worse than none.
        if ($letters === [] || count($letters) > self::MAX_ROWS) {
            return redirect()->to(site_url("{$direction}-letters?" . http_build_query(array_filter($values))))
                ->with('errors', [$letters === [] ? lang('App.letters.none') : lang('App.export.tooMany', [self::MAX_ROWS])]);
        }

        $rows  = array_map($columns, $letters);
        $title = lang("App.letters.{$direction}.plural");

        model(AuditLogModel::class)->record('letters_exported', service('currentUser')->get(), null, null, ['direction' => $direction, 'letters' => count($rows)]);

        return $this->sendSpreadsheet($title, [$title => [
            'widths' => array_column($rows[0], 1),
            'rows'   => [array_column($rows[0], 0), ...array_map(static fn (array $row): array => array_column($row, 2), $rows)],
        ]]);
    }

    /**
     * @param array<string, mixed> $letter
     *
     * @return list<array{string, int, string}>
     */
    private static function kind(array $letter): array
    {
        return [
            [lang('App.letters.category'), 14, lang('App.categories.' . $letter['category'])],
            [lang('App.letters.priority'), 14, lang('App.priorities.' . $letter['priority'])],
            [lang('App.letters.confidentiality'), 16, lang('App.confidentialities.' . $letter['confidentiality'])],
            [lang('App.common.status'), 18, status_label($letter['status'])],
        ];
    }
}
