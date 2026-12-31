<?php

namespace App\Libraries;

use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\HTTP\IncomingRequest;
use RuntimeException;

/**
 * Keeps letter PDFs outside the public folder. They are only sent by a controller
 * that has checked who is asking.
 */
class LetterFiles
{
    public function __construct(private readonly string $folder = WRITEPATH . 'uploads/letters/')
    {
    }

    /**
     * The largest PDF this server's PHP settings let through. Leaves room for the rest of the form.
     */
    public static function serverMegabytes(): int
    {
        $limits = [ini_parse_quantity((string) ini_get('upload_max_filesize')), ini_parse_quantity((string) ini_get('post_max_size')) - 1024 * 1024];
        // Zero means that PHP sets no limit.
        $limits = array_filter($limits, static fn (int $bytes): bool => $bytes > 0) ?: [100 * 1024 * 1024];

        return max(1, min(100, intdiv(min($limits), 1024 * 1024)));
    }

    public function maxMegabytes(): int
    {
        return min((int) service('systemSettings')->get('max_file_mb'), self::serverMegabytes());
    }

    public function maxBytes(): int
    {
        return $this->maxMegabytes() * 1024 * 1024;
    }

    public function fromRequest(IncomingRequest $request): ?UploadedFile
    {
        return $request->getFile('attachment');
    }

    /**
     * @return string|null The problem in the user's language, or null when the file is acceptable
     */
    public function problem(?UploadedFile $file): ?string
    {
        if ($file === null || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return lang('App.letters.fileRequired');
        }

        if (in_array($file->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $file->getSize() > $this->maxBytes()) {
            return lang('App.letters.fileTooLarge', [$this->maxMegabytes()]);
        }

        if (! $file->isValid()) {
            return lang('App.letters.fileFailed');
        }

        // getMimeType() reads the content; the type sent by the browser is not trusted.
        if (strtolower($file->getClientExtension()) !== 'pdf' || $file->getMimeType() !== 'application/pdf') {
            return lang('App.letters.fileNotPdf');
        }

        return null;
    }

    /**
     * @return array{original_name: string, stored_name: string, size: int, sha256: string}
     */
    public function store(UploadedFile $file): array
    {
        $details = [
            'original_name' => mb_substr(mb_scrub($file->getClientName()), 0, 255),
            'stored_name'   => date('Y') . '/' . bin2hex(random_bytes(16)) . '.pdf',
            'size'          => (int) $file->getSize(),
            'sha256'        => hash_file('sha256', $file->getTempName()),
        ];
        $file->move($this->folder . dirname($details['stored_name']), basename($details['stored_name']));

        return $details;
    }

    /**
     * @param array<string, mixed> $attachment Row of the attachments table
     *
     * @return array{original_name: string, stored_name: string, size: int, sha256: string}
     */
    public function copy(array $attachment): array
    {
        $storedName = date('Y') . '/' . bin2hex(random_bytes(16)) . '.pdf';
        $folder     = dirname($this->path($storedName));

        if ((! is_dir($folder) && ! mkdir($folder, 0755, true)) || ! copy($this->path($attachment['stored_name']), $this->path($storedName))) {
            throw new RuntimeException("Attachment {$attachment['id']} could not be copied.");
        }

        return [
            'original_name' => $attachment['original_name'],
            'stored_name'   => $storedName,
            'size'          => (int) $attachment['size'],
            'sha256'        => $attachment['sha256'],
        ];
    }

    public function path(string $storedName): string
    {
        return $this->folder . $storedName;
    }

    public function delete(string $storedName): void
    {
        @unlink($this->path($storedName));
    }
}
