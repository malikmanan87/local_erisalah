<?php

namespace App\Controllers;

use CodeIgniter\HTTP\RedirectResponse;

/**
 * What the head of department does with an outgoing letter.
 */
class OutgoingReviews extends OutgoingLetterController
{
    /**
     * Whoever prepared a letter does not decide about it as acting head.
     */
    protected function apply(array $letter, string $message, callable $action): RedirectResponse
    {
        return service('currentUser')->isActing() && (int) $letter['created_by'] === service('currentUser')->id()
            ? $this->refuse($letter, ['conflict' => lang('App.acting.ownLetter')])
            : parent::apply($letter, $message, $action);
    }

    public function approve(string $id): RedirectResponse
    {
        $reuseId = (int) $this->postText('reuse_letter_id') ?: null;

        return $this->apply($this->findOrFail($id), 'App.letters.approvedMessage', static fn (int $letterId, int $version, array $user) => service('outgoingWorkflow')
            ->approve($letterId, $version, $reuseId, $user));
    }

    public function sendBack(string $id): RedirectResponse
    {
        return $this->withNote($id, 'sendBack', 'App.letters.sentBackMessage');
    }

    public function revoke(string $id): RedirectResponse
    {
        return $this->withNote($id, 'revoke', 'App.letters.revokedMessage');
    }

    private function withNote(string $id, string $method, string $message): RedirectResponse
    {
        $letter = $this->findOrFail($id);
        $note   = $this->postText('note');
        $errors = $this->noteErrors('note', $note);

        return $errors !== [] ? $this->refuse($letter, $errors) : $this->apply($letter, $message, static fn (int $letterId, int $version, array $user) => service('outgoingWorkflow')
            ->{$method}($letterId, $version, $note, $user));
    }
}
