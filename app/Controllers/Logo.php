<?php

namespace App\Controllers;

use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Sends the organization's logo. It is public, because the login page shows it.
 */
class Logo extends BaseController
{
    public function show(string $name): ResponseInterface
    {
        $path = service('logoFile')->path($name);

        if ($name !== service('systemSettings')->get('logo_file') || ! is_file($path)) {
            throw PageNotFoundException::forPageNotFound();
        }

        // Every new logo gets a new name, so browsers may keep this one.
        return $this->response
            ->setHeader('Content-Type', str_ends_with($name, '.png') ? 'image/png' : 'image/jpeg')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Cache-Control', 'public, max-age=31536000, immutable')
            ->setBody(file_get_contents($path));
    }
}
