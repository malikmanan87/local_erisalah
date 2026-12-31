<?php

namespace App\Libraries;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;

class QrCode
{
    /**
     * Empty squares around the code, which scanners need to find it.
     */
    private const MARGIN = 4;

    /**
     * Drawn as shapes, so it stays sharp at any size on paper.
     */
    public static function svg(string $text): string
    {
        $matrix = Encoder::encode($text, ErrorCorrectionLevel::M())->getMatrix();
        $size   = $matrix->getWidth();
        $path   = '';

        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                if ($matrix->get($x, $y) === 1) {
                    $path .= 'M' . ($x + self::MARGIN) . ' ' . ($y + self::MARGIN) . 'h1v1h-1z';
                }
            }
        }

        $full = $size + 2 * self::MARGIN;

        return '<svg viewBox="0 0 ' . $full . ' ' . $full . '" shape-rendering="crispEdges" aria-hidden="true">'
            . '<path fill="#fff" d="M0 0h' . $full . 'v' . $full . 'H0z"/><path fill="#000" d="' . $path . '"/></svg>';
    }
}
