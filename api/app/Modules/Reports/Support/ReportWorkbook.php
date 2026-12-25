<?php

namespace App\Modules\Reports\Support;

use ZipArchive;

class ReportWorkbook
{
    /**
     * @param  list<array{name: string, headers: list<string>, rows: list<list<string>>}>  $sheets
     */
    public static function xlsx(array $sheets): string
    {
        $path = tempnam(sys_get_temp_dir(), 'fleet-report-');
        if ($path === false) {
            throw new \RuntimeException('The Excel export could not be written.');
        }

        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
            unlink($path);
            throw new \RuntimeException('The Excel export could not be written.');
        }

        $strings = [];
        $index = [];
        foreach ($sheets as $sheet) {
            foreach ([$sheet['headers'], ...$sheet['rows']] as $row) {
                foreach ($row as $value) {
                    if (! array_key_exists($value, $index)) {
                        $index[$value] = count($strings);
                        $strings[] = $value;
                    }
                }
            }
        }

        $shared = ['<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'];
        $shared[] = '<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="'.count($strings).'" uniqueCount="'.count($strings).'">';
        foreach ($strings as $value) {
            $shared[] = '<si><t>'.htmlspecialchars($value, ENT_XML1).'</t></si>';
        }
        $shared[] = '</sst>';

        $contentTypes = [
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>',
            '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">',
            '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>',
            '<Default Extension="xml" ContentType="application/xml"/>',
            '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>',
            '<Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/>',
        ];
        $workbookRels = [
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>',
            '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">',
        ];
        $workbookSheets = [];

        foreach ($sheets as $offset => $sheet) {
            $number = $offset + 1;
            $contentTypes[] = '<Override PartName="/xl/worksheets/sheet'.$number.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            $workbookRels[] = '<Relationship Id="rId'.$number.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$number.'.xml"/>';
            $workbookSheets[] = '<sheet name="'.htmlspecialchars(self::sheetName($sheet['name'], $number), ENT_XML1).'" sheetId="'.$number.'" r:id="rId'.$number.'"/>';
            $zip->addFromString('xl/worksheets/sheet'.$number.'.xml', self::sheetXml($sheet['headers'], $sheet['rows'], $index));
        }

        $sharedRel = count($sheets) + 1;
        $workbookRels[] = '<Relationship Id="rId'.$sharedRel.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/>';
        $workbookRels[] = '</Relationships>';
        $contentTypes[] = '</Types>';

        $zip->addFromString('[Content_Types].xml', implode('', $contentTypes));
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>'.implode('', $workbookSheets).'</sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', implode('', $workbookRels));
        $zip->addFromString('xl/sharedStrings.xml', implode('', $shared));
        $zip->close();

        $contents = (string) file_get_contents($path);
        unlink($path);

        return $contents;
    }

    /**
     * @param  list<string>  $headers
     * @param  list<list<string>>  $rows
     * @param  array<string, int>  $index
     */
    private static function sheetXml(array $headers, array $rows, array $index): string
    {
        $sheet = ['<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'];
        $sheet[] = '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';
        foreach ([$headers, ...$rows] as $rowNumber => $row) {
            $sheet[] = '<row r="'.($rowNumber + 1).'">';
            foreach ($row as $column => $value) {
                $cell = self::columnName($column).($rowNumber + 1);
                $sheet[] = '<c r="'.$cell.'" t="s"><v>'.$index[$value].'</v></c>';
            }
            $sheet[] = '</row>';
        }
        $sheet[] = '</sheetData></worksheet>';

        return implode('', $sheet);
    }

    private static function sheetName(string $name, int $number): string
    {
        $clean = preg_replace('/[\\\\\/\*\?\:\[\]]/', ' ', $name) ?? $name;
        $clean = trim($clean) === '' ? 'Sheet'.$number : trim($clean);

        return mb_substr($clean, 0, 31);
    }

    private static function columnName(int $index): string
    {
        $name = '';
        $index++;
        while ($index > 0) {
            $index--;
            $name = chr(65 + ($index % 26)).$name;
            $index = intdiv($index, 26);
        }

        return $name;
    }
}
