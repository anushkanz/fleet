<?php

namespace App\Modules\Fuel\Support;

use App\Modules\Fuel\Models\FuelRecord;
use App\Modules\Vehicles\Models\Vehicle;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class FuelFigures
{
    /**
     * @return array{km_per_litre: string|null, warnings: list<array{code: string, message: string}>}
     */
    public function forRecord(FuelRecord $record): array
    {
        $record->loadMissing('vehicle');
        $fills = $this->activeFills($record->vehicle);
        $kmPerLitre = $this->kmPerLitreById($fills);

        return [
            'km_per_litre' => $kmPerLitre[$record->id] ?? null,
            'warnings' => $record->isCancelled() ? [] : $this->warnings($record, $fills, $kmPerLitre),
        ];
    }

    /**
     * @param  Collection<int, FuelRecord>  $fills
     * @return array<int, string>
     */
    public function kmPerLitreById(Collection $fills): array
    {
        $values = [];
        $previousFull = null;
        $litresAfterPrevious = 0;

        foreach ($fills as $fill) {
            if ($previousFull instanceof FuelRecord) {
                $litresAfterPrevious += $fill->litres_hundredths;
            }

            if (! $fill->full_tank) {
                continue;
            }

            if ($previousFull instanceof FuelRecord && $litresAfterPrevious > 0) {
                $km = $fill->mileage - $previousFull->mileage;
                $values[$fill->id] = number_format(($km * 100) / $litresAfterPrevious, 2, '.', '');
            }

            $previousFull = $fill;
            $litresAfterPrevious = 0;
        }

        return $values;
    }

    /** @return Collection<int, FuelRecord> */
    public function activeFills(Vehicle $vehicle): Collection
    {
        return FuelRecord::query()
            ->where('vehicle_id', $vehicle->id)
            ->whereNull('cancelled_at')
            ->orderBy('fuel_date')
            ->orderBy('id')
            ->get();
    }

    /**
     * @param  Collection<int, FuelRecord>  $fills
     * @param  array<int, string>  $kmPerLitre
     * @return list<array{code: string, message: string}>
     */
    private function warnings(FuelRecord $record, Collection $fills, array $kmPerLitre): array
    {
        $warnings = [];
        $vehicle = $record->vehicle;

        if ($record->litres_hundredths > $vehicle->tank_size * 100) {
            $warnings[] = [
                'code' => 'tank_size',
                'message' => 'Litres exceed the tank size.',
            ];
        }

        $thisKm = $kmPerLitre[$record->id] ?? null;
        if ($thisKm !== null) {
            foreach ($fills as $fill) {
                if ($fill->id === $record->id) {
                    break;
                }
                $earlier = $kmPerLitre[$fill->id] ?? null;
                if ($earlier !== null && $this->ratioLessThan($record, $fill, $fills)) {
                    $warnings[] = [
                        'code' => 'unusual_use',
                        'message' => 'Km per litre is lower than an earlier full-tank fill.',
                    ];
                    break;
                }
            }
        }

        if ($vehicle->weekly_quota_hundredths !== null) {
            $fillDate = Carbon::parse($record->fuel_date->toDateString(), 'Asia/Colombo');
            $weekStart = $fillDate->copy()->startOfWeek(Carbon::MONDAY)->toDateString();
            $weekEnd = $fillDate->copy()->startOfWeek(Carbon::MONDAY)->addDays(6)->toDateString();
            $used = $fills
                ->filter(fn (FuelRecord $fill): bool => $fill->fuel_date->toDateString() >= $weekStart && $fill->fuel_date->toDateString() <= $weekEnd)
                ->sum('litres_hundredths');

            if ($used > $vehicle->weekly_quota_hundredths) {
                $warnings[] = [
                    'code' => 'weekly_quota',
                    'message' => 'This fill goes over the weekly quota.',
                ];
            }
        }

        return $warnings;
    }

    /**
     * @param  Collection<int, FuelRecord>  $fills
     */
    private function ratioLessThan(FuelRecord $current, FuelRecord $earlier, Collection $fills): bool
    {
        $currentParts = $this->ratioParts($current, $fills);
        $earlierParts = $this->ratioParts($earlier, $fills);

        if ($currentParts === null || $earlierParts === null) {
            return false;
        }

        return $currentParts['km'] * $earlierParts['litres'] < $earlierParts['km'] * $currentParts['litres'];
    }

    /**
     * @param  Collection<int, FuelRecord>  $fills
     * @return array{km: int, litres: int}|null
     */
    private function ratioParts(FuelRecord $fullTank, Collection $fills): ?array
    {
        if (! $fullTank->full_tank) {
            return null;
        }

        $previousFull = null;
        $litresAfterPrevious = 0;

        foreach ($fills as $fill) {
            if ($previousFull instanceof FuelRecord) {
                $litresAfterPrevious += $fill->litres_hundredths;
            }

            if ($fill->id === $fullTank->id) {
                if (! $previousFull instanceof FuelRecord || $litresAfterPrevious <= 0) {
                    return null;
                }

                return [
                    'km' => $fill->mileage - $previousFull->mileage,
                    'litres' => $litresAfterPrevious,
                ];
            }

            if ($fill->full_tank) {
                $previousFull = $fill;
                $litresAfterPrevious = 0;
            }
        }

        return null;
    }
}
