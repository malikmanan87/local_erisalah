<?php

namespace App\Controllers;

use App\Models\AuditLogModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * The controller must have checked that the user may see the letter and this file.
 */
trait SendsLetterPdf
{
    /**
     * @param array<string, mixed> $attachment
     */
    private function sendPdf(array $attachment, string $fileName): ResponseInterface
    {
        $path = service('letterFiles')->path($attachment['stored_name']);

        if (! is_file($path)) {
            log_message('error', "Attachment {$attachment['id']} is missing from disk.");

            throw PageNotFoundException::forPageNotFound();
        }

        model(AuditLogModel::class)->record('attachment_opened', service('currentUser')->get(), 'letter', (int) $attachment['letter_id'], ['attachment_id' => (int) $attachment['id']]);

        return $this->response->download($path, null)
            ->setFileName(str_replace('/', '-', $fileName) . '.pdf')
            ->setContentType('application/pdf', '')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->inline();
    }
}
