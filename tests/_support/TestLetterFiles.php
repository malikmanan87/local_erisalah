<?php

namespace Tests\Support;

use App\Libraries\LetterFiles;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\HTTP\IncomingRequest;

/**
 * PHP only accepts real HTTP uploads, so tests supply the file here.
 */
class TestLetterFiles extends LetterFiles
{
    public ?UploadedFile $next = null;

    public function fromRequest(IncomingRequest $request): ?UploadedFile
    {
        return $this->next;
    }

    public static function upload(string $content, string $name = 'letter.pdf', int $error = UPLOAD_ERR_OK, ?int $size = null): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'letter');
        file_put_contents($path, $content);

        return new class ($path, $name, 'application/pdf', $size ?? strlen($content), $error) extends UploadedFile {
            public function isValid(): bool
            {
                return $this->error === UPLOAD_ERR_OK;
            }

            public function move(string $targetPath, ?string $name = null, bool $overwrite = false)
            {
                if (! is_dir($targetPath)) {
                    mkdir($targetPath, 0700, true);
                }

                return rename($this->path, $targetPath . '/' . $name);
            }
        };
    }
}
