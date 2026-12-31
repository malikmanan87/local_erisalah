<?php

namespace App\Libraries;

/**
 * Letter number formats such as {DEPT}/IN/{YEAR}/{NO}.
 */
class NumberFormat
{
    public const MAX_NUMBER = 999999;

    /**
     * What is left of a format once the department and year are filled in.
     */
    public static function base(string $format, string $code, int $year): string
    {
        return strtr($format, ['{DEPT}' => $code, '{YEAR}' => (string) $year]);
    }

    public static function fill(string $base, int $number, int $digits): string
    {
        return str_replace('{NO}', sprintf('%0' . $digits . 'd', $number), $base);
    }

    /**
     * The year whose series a new number belongs to, or 0 for a series that never restarts.
     */
    public static function period(string $format, bool $restartYearly, int $year): int
    {
        return $restartYearly && str_contains($format, '{YEAR}') ? $year : 0;
    }

    /**
     * @param int $maxLength Of the finished number, for the longest department code
     *
     * @return string|null Language key of the problem, or null when the format is acceptable
     */
    public static function problem(string $format, int $maxLength): ?string
    {
        if (preg_match('#\A(?:[A-Za-z0-9 ._/()-]|\{(?:DEPT|YEAR|NO)\})+\z#', $format) !== 1) {
            return 'App.settings.formatCharacters';
        }

        if (substr_count($format, '{NO}') !== 1) {
            return 'App.settings.formatNumber';
        }

        $longest = self::fill(self::base($format, str_repeat('X', 10), 2000), self::MAX_NUMBER, 6);

        return strlen($longest) > $maxLength ? 'App.settings.formatLength' : null;
    }
}
