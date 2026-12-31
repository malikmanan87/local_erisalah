<?php

namespace App\Libraries;

use DateTimeImmutable;
use RuntimeException;
use ZipArchive;

/**
 * Writes a small Excel file (.xlsx). Text is always stored as text, so a subject that starts
 * with "=" can never run as a formula.
 */
class Spreadsheet
{
    private const HEADING = 1;
    private const DATE    = 2;

    private const MAIN      = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
    private const RELATIONS = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
    private const PACKAGE   = 'http://schemas.openxmlformats.org/package/2006';

    /**
     * @param array<string, array{widths: list<int>, rows: list<list<DateTimeImmutable|int|string|null>>}> $sheets
     *                                                                                                            By name; the first row holds the headings
     */
    public static function build(array $sheets): string
    {
        $files = ['xl/styles.xml' => self::styles()];
        $list  = $links = $types = '';
        $n     = 0;

        foreach ($sheets as $name => $sheet) {
            $n++;
            $files["xl/worksheets/sheet{$n}.xml"] = self::sheet($sheet);

            // Excel refuses these characters and names of more than 31.
            $name   = self::text(mb_substr((string) preg_replace('~[\[\]:*?/\\\\]~', ' ', $name), 0, 31));
            $list  .= "<sheet name=\"{$name}\" sheetId=\"{$n}\" r:id=\"rId{$n}\"/>";
            $links .= "<Relationship Id=\"rId{$n}\" Type=\"" . self::RELATIONS . "/worksheet\" Target=\"worksheets/sheet{$n}.xml\"/>";
            $types .= "<Override PartName=\"/xl/worksheets/sheet{$n}.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml\"/>";
        }

        $n++;
        $files['xl/workbook.xml'] = '<workbook xmlns="' . self::MAIN . '" xmlns:r="' . self::RELATIONS . "\"><sheets>{$list}</sheets></workbook>";
        $files['xl/_rels/workbook.xml.rels'] = '<Relationships xmlns="' . self::PACKAGE . "/relationships\">{$links}"
            . "<Relationship Id=\"rId{$n}\" Type=\"" . self::RELATIONS . '/styles" Target="styles.xml"/></Relationships>';
        $files['_rels/.rels'] = '<Relationships xmlns="' . self::PACKAGE . '/relationships"><Relationship Id="rId1" Type="' . self::RELATIONS . '/officeDocument" Target="xl/workbook.xml"/></Relationships>';
        $files['[Content_Types].xml'] = '<Types xmlns="' . self::PACKAGE . '/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . "<Override PartName=\"/xl/styles.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml\"/>{$types}</Types>";

        return self::zip($files);
    }

    /**
     * @param array{widths: list<int>, rows: list<list<DateTimeImmutable|int|string|null>>} $sheet
     */
    private static function sheet(array $sheet): string
    {
        $columns = $rows = '';

        foreach ($sheet['widths'] as $i => $width) {
            $columns .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . "\" width=\"{$width}\" customWidth=\"1\"/>";
        }

        foreach ($sheet['rows'] as $i => $row) {
            $rows .= '<row>' . implode('', array_map(static fn (DateTimeImmutable|int|string|null $value): string => self::cell($value, $i === 0), $row)) . '</row>';
        }

        // The headings stay in view while scrolling.
        return '<worksheet xmlns="' . self::MAIN . '"><sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . "<cols>{$columns}</cols><sheetData>{$rows}</sheetData></worksheet>";
    }

    private static function cell(DateTimeImmutable|int|string|null $value, bool $heading): string
    {
        return match (true) {
            $value === null || $value === ''    => '<c/>',
            is_int($value)                      => "<c><v>{$value}</v></c>",
            // Excel counts the days since 30 December 1899.
            $value instanceof DateTimeImmutable => '<c s="' . self::DATE . '"><v>' . (new DateTimeImmutable('1899-12-30'))->diff($value->setTime(0, 0))->days . '</v></c>',
            default                             => '<c t="inlineStr"' . ($heading ? ' s="' . self::HEADING . '"' : '') . '><is><t xml:space="preserve">' . self::text($value) . '</t></is></c>',
        };
    }

    private static function text(string $value): string
    {
        // One character that XML does not allow would make the whole file unreadable.
        $value = (string) preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', mb_scrub($value, 'UTF-8'));

        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private static function styles(): string
    {
        return '<styleSheet xmlns="' . self::MAIN . '"><numFmts count="1"><numFmt numFmtId="164" formatCode="dd/mm/yyyy"/></numFmts>'
            . '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
            . '<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>'
            . '<borders count="1"><border/></borders><cellStyleXfs count="1"><xf/></cellStyleXfs>'
            . '<cellXfs count="3"><xf xfId="0"/><xf xfId="0" fontId="1" applyFont="1"/><xf xfId="0" numFmtId="164" applyNumberFormat="1"/></cellXfs></styleSheet>';
    }

    /**
     * @param array<string, string> $files Contents by path
     */
    private static function zip(array $files): string
    {
        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip  = new ZipArchive();

        try {
            if ($path === false || $zip->open($path, ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('The Excel file could not be created.');
            }

            foreach ($files as $name => $content) {
                $zip->addFromString($name, '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n" . $content);
            }

            if (! $zip->close()) {
                throw new RuntimeException('The Excel file could not be written.');
            }

            return (string) file_get_contents($path);
        } finally {
            if ($path !== false) {
                @unlink($path);
            }
        }
    }
}
