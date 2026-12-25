<?php

namespace App\Modules\Trips\Support;

use App\Modules\Fuel\Models\FuelRecord;
use App\Modules\Fuel\Support\FuelLitres;
use App\Modules\Trips\Models\Trip;
use App\Modules\Vehicles\Models\Vehicle;
use Illuminate\Support\Collection;

class PaperBookPdf
{
    private const LINES_PER_PAGE = 42;

    private const WRAP_WIDTH = 150;

    /**
     * @param  Collection<int, Trip>  $trips
     * @param  Collection<int, FuelRecord>  $fills
     */
    public function render(Vehicle $vehicle, string $from, string $to, Collection $trips, Collection $fills): string
    {
        $lines = [
            'Paper book',
            'Vehicle: '.$vehicle->registration_number,
            'Dates: '.$from.' to '.$to,
            '',
            'Trips',
            $this->tripHeader(),
        ];

        if ($trips->isEmpty()) {
            $lines[] = 'No trips in this date range.';
        }

        foreach ($trips as $trip) {
            $lines[] = $this->tripLine($trip);
        }

        $lines[] = '';
        $lines[] = 'Fuel';
        $lines[] = $this->fuelHeader();

        if ($fills->isEmpty()) {
            $lines[] = 'No fuel fills in this date range.';
        }

        foreach ($fills as $fill) {
            $lines[] = $this->fuelLine($fill);
        }

        return $this->pdf($lines);
    }

    private function tripHeader(): string
    {
        return implode(' | ', [
            'Date',
            'Driver',
            'Start km',
            'End km',
            'Details',
            'Use',
            'Job',
            'Litres',
            'Cost',
            'Fuel km',
            'Method',
            'Full tank',
            'Card last four',
            'Mismatch',
            'Cancelled',
        ]);
    }

    private function tripLine(Trip $trip): string
    {
        return implode(' | ', [
            $trip->trip_date->toDateString(),
            $trip->driver->name,
            (string) $trip->start_mileage,
            (string) $trip->end_mileage,
            $trip->details,
            $trip->use->value,
            $trip->job === null ? '' : $trip->job->purpose,
            '',
            '',
            '',
            '',
            '',
            '',
            $trip->mismatch_reason === null ? '' : $trip->mismatch_reason->value,
            $trip->isCancelled() ? 'Cancelled' : '',
        ]);
    }

    private function fuelHeader(): string
    {
        return implode(' | ', [
            'Date',
            'Mileage',
            'Litres',
            'Cost LKR',
            'Method',
            'Full tank',
            'Card last four',
            'Coupon',
            'Cancelled',
        ]);
    }

    private function fuelLine(FuelRecord $fill): string
    {
        return implode(' | ', [
            $fill->fuel_date->toDateString(),
            (string) $fill->mileage,
            FuelLitres::format($fill->litres_hundredths),
            number_format($fill->cost_cents / 100, 2, '.', ''),
            $fill->method->value,
            $fill->full_tank ? 'Yes' : 'No',
            $fill->card_last_four ?? '',
            $fill->coupon_code ?? '',
            $fill->isCancelled() ? 'Cancelled' : '',
        ]);
    }

    /**
     * @param  list<string>  $lines
     */
    private function pdf(array $lines): string
    {
        $wrapped = [];
        foreach ($lines as $line) {
            foreach ($this->wrap($line) as $part) {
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
            $content = $this->pageContent($pageLines);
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
    private function pageContent(array $lines): string
    {
        $content = "BT\n/F1 8 Tf\n20 565 Td\n12 TL\n";
        foreach ($lines as $index => $line) {
            $escaped = $this->escape($line);
            $content .= $index === 0 ? "({$escaped}) Tj\n" : "T*\n({$escaped}) Tj\n";
        }
        $content .= "ET\n";

        return $content;
    }

    /**
     * @return list<string>
     */
    private function wrap(string $line): array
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

    private function escape(string $value): string
    {
        $ascii = preg_replace('/[^\x20-\x7E]/', '?', $value) ?? $value;

        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $ascii);
    }
}
