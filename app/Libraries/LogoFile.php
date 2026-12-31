<?php

namespace App\Libraries;

use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\HTTP\IncomingRequest;

/**
 * The organization's logo. SVG is not accepted, because it can carry scripts.
 */
class LogoFile
{
    public const MAX_BYTES = 1024 * 1024;

    private const MAX_SIDE = 3000;
    private const TYPES    = [IMAGETYPE_PNG => 'png', IMAGETYPE_JPEG => 'jpg'];

    public function __construct(private readonly string $folder = WRITEPATH . 'uploads/logo/')
    {
    }

    public function fromRequest(IncomingRequest $request): ?UploadedFile
    {
        return $request->getFile('logo');
    }

    /**
     * @return string|null Language key of the problem, or null when the file is acceptable
     */
    public function problem(UploadedFile $file): ?string
    {
        if (in_array($file->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $file->getSize() > self::MAX_BYTES) {
            return 'App.system.logoTooLarge';
        }

        if (! $file->isValid()) {
            return 'App.letters.fileFailed';
        }

        $image = @getimagesize($file->getTempName());

        if ($image === false || ! isset(self::TYPES[$image[2]])) {
            return 'App.system.logoType';
        }

        return max($image[0], $image[1]) > self::MAX_SIDE ? 'App.system.logoTooLarge' : null;
    }

    /**
     * @return string Name of the stored file
     */
    public function store(UploadedFile $file): string
    {
        $name = bin2hex(random_bytes(16)) . '.' . self::TYPES[getimagesize($file->getTempName())[2]];
        $file->move($this->folder, $name);

        return $name;
    }

    public function path(string $name): string
    {
        return $this->folder . $name;
    }

    public function delete(string $name): void
    {
        if ($name !== '') {
            @unlink($this->path($name));
        }
    }
}
