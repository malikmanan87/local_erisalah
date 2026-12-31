<?php

namespace Tests\Support;

use App\Libraries\LogoFile;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\HTTP\IncomingRequest;

/**
 * PHP only accepts real HTTP uploads, so tests supply the logo here.
 */
class TestLogoFile extends LogoFile
{
    public ?UploadedFile $next = null;

    public function fromRequest(IncomingRequest $request): ?UploadedFile
    {
        return $this->next;
    }
}
