<?php

namespace App\Controllers;

use App\Enums\Role;
use App\Exceptions\LetterConflict;
use App\Models\LetterModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * What the head of department does with an incoming letter.
 */
class LetterReviews extends BaseController
{
    use ReadsAssignment;

    public function returnToAdmin(string $id): RedirectResponse
    {
        $note = $this->postText('note');

        if ($note === '' || mb_strlen($note) > 500) {
            return $this->back($id)->withInput()->with('errors', ['note' => lang('App.letters.noteLength')]);
        }

        return $this->apply($id, 'App.letters.returnedMessage', static fn (int $letterId, int $version, array $user) => service('letterWorkflow')
            ->returnToAdmin($letterId, $version, $note, $user));
    }

    public function distribute(string $id): RedirectResponse
    {
        [$officers, $instruction, $dueDate, $errors] = $this->assignment([Role::Officer]);

        if ($errors !== []) {
            return $this->back($id)->withInput()->with('errors', $errors);
        }

        return $this->apply($id, 'App.letters.distributedMessage', static fn (int $letterId, int $version, array $user) => service('letterWorkflow')
            ->distribute($letterId, $version, $officers, $instruction, $dueDate, $user));
    }

    public function recall(string $id): RedirectResponse
    {
        return $this->apply($id, 'App.letters.recalledMessage', static fn (int $letterId, int $version, array $user) => service('letterWorkflow')
            ->recall($letterId, $version, $user));
    }

    public function reopen(string $id): RedirectResponse
    {
        $reason     = $this->postText('reopen_reason');
        $assignment = (int) $this->postText('assignment_id');

        if ($reason === '' || mb_strlen($reason) > 500) {
            return $this->back($id)->withInput()->with('errors', ['reopen_reason' => lang('App.letters.reasonLength')]);
        }

        return $this->apply($id, 'App.letters.reopenedMessage', static fn (int $letterId, int $version, array $user) => service('letterWorkflow')
            ->reopen($letterId, $version, $assignment, $reason, $user));
    }

    public function declassify(string $id): RedirectResponse
    {
        return $this->apply($id, 'App.letters.declassifiedMessage', static fn (int $letterId, int $version, array $user) => service('letterWorkflow')
            ->declassify($letterId, $version, $user));
    }

    /**
     * @param callable(int, int, array<string, mixed>): void $action
     */
    private function apply(string $id, string $message, callable $action): RedirectResponse
    {
        $user   = service('currentUser')->get();
        $letter = model(LetterModel::class)->findIncoming((int) $id, $user) ?? throw PageNotFoundException::forPageNotFound();

        try {
            $action((int) $letter['id'], (int) $this->postText('version'), $user);
        } catch (LetterConflict $e) {
            return $this->back($id)->withInput()->with('errors', ['conflict' => lang($e->getMessage())]);
        }

        return $this->back($id)->with('message', lang($message, [$letter['registration_no']]));
    }

    private function back(string $id): RedirectResponse
    {
        return redirect()->to(site_url('incoming-letters/' . (int) $id));
    }
}
