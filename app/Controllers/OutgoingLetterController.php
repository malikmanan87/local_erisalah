<?php

namespace App\Controllers;

use App\Exceptions\LetterConflict;
use App\Models\LetterModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Shared by the people who prepare outgoing letters and the head who approves them.
 */
abstract class OutgoingLetterController extends BaseController
{
    /**
     * Letters the user may not see look the same as letters that do not exist.
     *
     * @return array<string, mixed>
     */
    protected function findOrFail(string $id): array
    {
        return model(LetterModel::class)->findOutgoing((int) $id, service('currentUser')->get())
            ?? throw PageNotFoundException::forPageNotFound();
    }

    /**
     * @param array<string, mixed>                           $letter
     * @param callable(int, int, array<string, mixed>): void $action
     */
    protected function apply(array $letter, string $message, callable $action): RedirectResponse
    {
        $redirect = redirect()->to(site_url('outgoing-letters/' . $letter['id']));

        try {
            $action((int) $letter['id'], (int) $this->postText('version'), service('currentUser')->get());
        } catch (LetterConflict $e) {
            return $redirect->withInput()->with('errors', ['conflict' => lang($e->getMessage())]);
        }

        // The number may have been assigned just now.
        $letter = $this->findOrFail((string) $letter['id']);

        return $redirect->with('message', lang($message, [$letter['registration_no'] ?? $letter['subject']]));
    }

    /**
     * @param array<string, mixed>  $letter
     * @param array<string, string> $errors
     */
    protected function refuse(array $letter, array $errors): RedirectResponse
    {
        return redirect()->to(site_url('outgoing-letters/' . $letter['id']))->withInput()->with('errors', $errors);
    }

    /**
     * @return array<string, string> Empty when the text is acceptable
     */
    protected function noteErrors(string $name, string $text): array
    {
        return $text === '' || mb_strlen($text) > 500 ? [$name => lang('App.letters.reasonLength')] : [];
    }
}
