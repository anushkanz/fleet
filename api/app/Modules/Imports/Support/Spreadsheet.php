<?php

namespace App\Modules\Imports\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use ZipArchive;

class Spreadsheet
{
    /**
     * @param  list<string>  $headers
     * @param  list<list<string>>  $rows
     */
    public static function csv(array $headers, array $rows = []): string
    {
        $handle = fopen('php://temp', 'r+');
        if ($handle === false) {
            throw ValidationException::withMessages(['file' => ['The template could not be written.']]);
        }

        fputcsv($handle, $headers);
        foreach ($rows as $row) {
            fputcsv($handle, $row);
        }
        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return $csv === false ? '' : $csv;
    }

    /**
     * @param  list<string>  $headers
     * @param  list<list<string>>  $rows
     */
    public static function xlsx(array $headers, array $rows = []): string
    {
        $path = tempnam(sys_get_temp_dir(), 'fleet-xlsx-');
        if ($path === false) {
            throw ValidationException::withMessages(['file' => ['The template could not be written.']]);
        }

        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
            unlink($path);
            throw ValidationException::withMessages(['file' => ['The template could not be written.']]);
        }

        $strings = [];
        $index = [];
        $sheetRows = [$headers, ...$rows];
        foreach ($sheetRows as $row) {
            foreach ($row as $value) {
                if (! array_key_exists($value, $index)) {
                    $index[$value] = count($strings);
                    $strings[] = $value;
                }
            }
        }

        $shared = ['<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'];
        $shared[] = '<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="'.count($strings).'" uniqueCount="'.count($strings).'">';
        foreach ($strings as $value) {
            $shared[] = '<si><t>'.htmlspecialchars($value, ENT_XML1).'</t></si>';
        }
        $shared[] = '</sst>';

        $sheet = ['<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'];
        $sheet[] = '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';
        foreach ($sheetRows as $rowNumber => $row) {
            $sheet[] = '<row r="'.($rowNumber + 1).'">';
            foreach ($row as $column => $value) {
                $cell = self::columnName($column).($rowNumber + 1);
                $sheet[] = '<c r="'.$cell.'" t="s"><v>'.$index[$value].'</v></c>';
            }
            $sheet[] = '</row>';
        }
        $sheet[] = '</sheetData></worksheet>';

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Sheet1" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/></Relationships>');
        $zip->addFromString('xl/sharedStrings.xml', implode('', $shared));
        $zip->addFromString('xl/worksheets/sheet1.xml', implode('', $sheet));
        $zip->close();

        $contents = (string) file_get_contents($path);
        unlink($path);

        return $contents;
    }

    /**
     * @return list<list<string>>
     */
    public static function read(UploadedFile $file): array
    {
        $name = strtolower($file->getClientOriginalName());
        $path = $file->getRealPath() ?: $file->getPathname();

        if (str_ends_with($name, '.csv')) {
            return self::readCsv($path);
        }

        if (str_ends_with($name, '.xlsx')) {
            return self::readXlsx($path);
        }

        throw ValidationException::withMessages([
            'file' => ['Use a CSV or Excel template.'],
        ]);
    }

    /**
     * @return list<list<string>>
     */
    private static function readCsv(string $path): array
    {
        $handle = fopen($path, 'r');
        if ($handle === false) {
            throw ValidationException::withMessages(['file' => ['The spreadsheet could not be read.']]);
        }

        $rows = [];
        $first = true;
        while (($row = fgetcsv($handle)) !== false) {
            if ($first) {
                $row[0] = isset($row[0]) ? preg_replace('/^\xEF\xBB\xBF/', '', (string) $row[0]) ?? (string) $row[0] : '';
                $first = false;
            }
            $rows[] = array_map(fn ($value): string => trim((string) $value), $row);
        }
        fclose($handle);

        return $rows;
    }

    /**
     * @return list<list<string>>
     */
    private static function readXlsx(string $path): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw ValidationException::withMessages(['file' => ['The spreadsheet could not be read.']]);
        }

        $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        if ($sheetXml === false) {
            throw ValidationException::withMessages(['file' => ['The spreadsheet could not be read.']]);
        }

        $strings = [];
        if (is_string($sharedXml) && $sharedXml !== '') {
            $shared = simplexml_load_string($sharedXml);
            if ($shared !== false) {
                foreach ($shared->si as $item) {
                    $strings[] = trim(html_entity_decode(strip_tags($item->asXML() ?: ''), ENT_XML1));
                }
            }
        }

        $sheet = simplexml_load_string($sheetXml);
        if ($sheet === false) {
            throw ValidationException::withMessages(['file' => ['The spreadsheet could not be read.']]);
        }

        $rows = [];
        foreach ($sheet->sheetData->row as $row) {
            $values = [];
            foreach ($row->c as $cell) {
                $ref = (string) $cell['r'];
                $column = self::columnIndex($ref);
                $type = (string) $cell['t'];
                $raw = trim((string) $cell->v);
                if ($type === 's') {
                    $values[$column] = $strings[(int) $raw] ?? '';
                } elseif ($type === 'inlineStr') {
                    $values[$column] = trim((string) $cell->is->t);
                } else {
                    $values[$column] = $raw;
                }
            }
            if ($values === []) {
                $rows[] = [];

                continue;
            }
            $width = max(array_keys($values)) + 1;
            $line = [];
            for ($i = 0; $i < $width; $i++) {
                $line[] = $values[$i] ?? '';
            }
            $rows[] = $line;
        }

        return $rows;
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

    private static function columnIndex(string $cell): int
    {
        $letters = preg_replace('/\d+/', '', $cell) ?? '';
        $index = 0;
        foreach (str_split($letters) as $letter) {
            $index = ($index * 26) + (ord($letter) - 64);
        }

        return max(0, $index - 1);
    }
}
