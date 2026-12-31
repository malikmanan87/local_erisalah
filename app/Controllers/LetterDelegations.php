<?php

namespace App\Controllers;

use App\Enums\Role;
use App\Exceptions\LetterConflict;
use App\Models\LetterAssignmentModel;
use App\Models\LetterModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * An officer passes work on a letter to colleagues, and stays responsible for it.
 */
class LetterDelegations extends BaseController
{
    use ReadsAssignment;

    public function store(string $id): RedirectResponse
    {
        $user   = service('currentUser')->get();
        $letter = $this->findOrFail($id);
        $own    = model(LetterAssignmentModel::class)->where(['letter_id' => $letter['id'], 'officer_id' => $user['id']])->first();

        if ($own === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        [$people, $instruction, $dueDate, $errors] = $this->assignment([Role::Officer, Role::Viewer], LetterAssignmentModel::lastDelegationDay($own));

        if ($errors !== []) {
            return $this->back($letter)->withInput()->with('errors', $errors);
        }

        return $this->apply($letter, lang('App.letters.delegatedMessage', [implode(', ', $people)]), static fn () => service('letterWorkflow')
            ->delegate((int) $letter['id'], $people, $instruction, $dueDate, $user));
    }

    public function withdraw(string $id): RedirectResponse
    {
        $letter     = $this->findOrFail($id);
        $assignment = (int) $this->postText('assignment_id');

        return $this->apply($letter, lang('App.letters.delegationWithdrawnMessage'), static fn () => service('letterWorkflow')
            ->withdrawDelegation((int) $letter['id'], $assignment, service('currentUser')->get()));
    }

    /**
     * @param array<string, mixed> $letter
     * @param callable(): void     $action
     */
    private function apply(array $letter, string $message, callable $action): RedirectResponse
    {
        try {
            $action();
        } catch (LetterConflict $e) {
            return $this->back($letter)->withInput()->with('errors', ['conflict' => lang($e->getMessage())]);
        }

        return $this->back($letter)->with('message', $message);
    }

    /**
     * @return array<string, mixed>
     */
    private function findOrFail(string $id): array
    {
        return model(LetterModel::class)->findIncoming((int) $id, service('currentUser')->get()) ?? throw PageNotFoundException::forPageNotFound();
    }

    /**
     * @param array<string, mixed> $letter
     */
    private function back(array $letter): RedirectResponse
    {
        return redirect()->to(site_url('incoming-letters/' . $letter['id']));
    }
}
