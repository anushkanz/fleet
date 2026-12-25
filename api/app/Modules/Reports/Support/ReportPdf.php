<?php

namespace App\Modules\Reports\Support;

class ReportPdf
{
    private const LINES_PER_PAGE = 42;

    private const WRAP_WIDTH = 150;

    /**
     * @param  list<array{name: string, headers: list<string>, rows: list<list<string>>}>  $sheets
     * @param  list<array{label: string, current: int, previous: int}>  $charts
     */
    public static function render(string $title, array $sheets, array $charts): string
    {
        $lines = [$title, ''];
        if ($charts !== []) {
            $lines[] = 'Charts';
            foreach ($charts as $chart) {
                $lines[] = $chart['label'].' this '.$chart['current'].' previous '.$chart['previous'];
                $lines[] = 'This     '.self::chartBars($chart['current'], $chart['current'], $chart['previous']);
                $lines[] = 'Previous '.self::chartBars($chart['previous'], $chart['current'], $chart['previous']);
            }
            $lines[] = '';
        }

        foreach ($sheets as $sheet) {
            $lines[] = $sheet['name'];
            $lines[] = implode(' | ', $sheet['headers']);
            if ($sheet['rows'] === []) {
                $lines[] = 'None.';
            }
            foreach ($sheet['rows'] as $row) {
                $lines[] = implode(' | ', $row);
            }
            $lines[] = '';
        }

        return self::pdf($lines);
    }

    private static function chartBars(int $value, int $current, int $previous): string
    {
        $max = max($current, $previous, 1);
        $width = (int) round(($value / $max) * 20);

        return str_repeat('#', $width);
    }

    /**
     * @param  list<string>  $lines
     */
    private static function pdf(array $lines): string
    {
        $wrapped = [];
        foreach ($lines as $line) {
            foreach (self::wrap($line) as $part) {
                $wrapped[] = $part;
            }
        }

        $pages = array_chunk($wrapped, self::LINES_PER_PAGE);
        if ($pages === []) {
            $pages = [[]];
        }

        $pageCount = count($pages);
        $fontId = 3 + ($pageCount * 2);
        $kids = [];
        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
        ];

        $nextId = 3;
        foreach ($pages as $pageLines) {
            $pageId = $nextId++;
            $contentId = $nextId++;
            $kids[] = $pageId.' 0 R';
            $content = self::pageContent($pageLines);
            $objects[$pageId] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 842 595] /Contents '.$contentId.' 0 R /Resources << /Font << /F1 '.$fontId.' 0 R >> >> >>';
            $objects[$contentId] = '<< /Length '.strlen($content)." >>\nstream\n{$content}endstream";
        }

        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', $kids).'] /Count '.$pageCount.' >>';
        $objects[$fontId] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';
        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        $size = $fontId + 1;
        foreach ($objects as $index => $object) {
            $offsets[$index] = strlen($pdf);
            $pdf .= $index." 0 obj\n{$object}\nendobj\n";
        }

        $xref = strlen($pdf);
        $pdf .= "xref\n0 {$size}\n0000000000 65535 f \n";
        for ($i = 1; $i < $size; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size {$size} /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";

        return $pdf;
    }

    /**
     * @param  list<string>  $lines
     */
    private static function pageContent(array $lines): string
    {
        $content = "BT\n/F1 8 Tf\n20 565 Td\n12 TL\n";
        foreach ($lines as $index => $line) {
            $escaped = self::escape($line);
            $content .= $index === 0 ? "({$escaped}) Tj\n" : "T*\n({$escaped}) Tj\n";
        }
        $content .= "ET\n";

        return $content;
    }

    /**
     * @return list<string>
     */
    private static function wrap(string $line): array
    {
        if (strlen($line) <= self::WRAP_WIDTH) {
            return [$line];
        }

        $parts = [];
        while (strlen($line) > self::WRAP_WIDTH) {
            $chunk = substr($line, 0, self::WRAP_WIDTH);
            $break = strrpos($chunk, ' ');
            if ($break === false || $break < 20) {
                $break = self::WRAP_WIDTH;
            }
            $parts[] = substr($line, 0, $break);
            $line = ltrim(substr($line, $break));
        }
        if ($line !== '') {
            $parts[] = $line;
        }

        return $parts;
    }

    private static function escape(string $value): string
    {
        $ascii = preg_replace('/[^\x20-\x7E]/', '?', $value) ?? $value;

        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $ascii);
    }
}
