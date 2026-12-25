<?php

namespace App\Modules\Reminders\Support;

use App\Modules\Drivers\Models\Driver;
use App\Modules\Expenses\Models\Expense;
use App\Modules\Vehicles\Models\VehicleDocument;
use Illuminate\Support\Carbon;

class DailyReminderDigest
{
    /** @var list<int> */
    public const DOCUMENT_AND_LICENCE_DAYS = [30, 14, 7];

    /**
     * @return array{
     *     missing_invoices: list<array{date: string, vehicle: string, description: string, amount_cents: int}>,
     *     documents: list<array{vehicle: string, type: string, expires_on: string, days: int}>,
     *     licences: list<array{driver: string, expires_on: string, days: int}>
     * }
     */
    public function collect(): array
    {
        return [
            'missing_invoices' => $this->missingInvoices(),
            'documents' => $this->documents(),
            'licences' => $this->licences(),
        ];
    }

    /**
     * @return list<array{date: string, vehicle: string, description: string, amount_cents: int}>
     */
    private function missingInvoices(): array
    {
        $expenses = Expense::query()
            ->with('vehicle')
            ->whereNull('invoice_id')
            ->whereNull('cancelled_at')
            ->orderBy('expense_date')
            ->orderBy('id')
            ->get();

        $rows = [];

        foreach ($expenses as $expense) {
            $rows[] = [
                'date' => $expense->expense_date->toDateString(),
                'vehicle' => $expense->vehicle->registration_number,
                'description' => $expense->description,
                'amount_cents' => $expense->amount_cents,
            ];
        }

        return $rows;
    }

    /**
     * @return list<array{vehicle: string, type: string, expires_on: string, days: int}>
     */
    private function documents(): array
    {
        $documents = VehicleDocument::query()
            ->with('vehicle')
            ->where('current', true)
            ->whereNull('cancelled_at')
            ->whereHas('vehicle', fn ($query) => $query->whereNull('cancelled_at'))
            ->orderBy('expires_on')
            ->orderBy('id')
            ->get();

        $rows = [];

        foreach ($documents as $document) {
            $days = $this->daysUntil($document->expires_on->toDateString());

            if (! in_array($days, self::DOCUMENT_AND_LICENCE_DAYS, true)) {
                continue;
            }

            $rows[] = [
                'vehicle' => $document->vehicle->registration_number,
                'type' => $document->type->value,
                'expires_on' => $document->expires_on->toDateString(),
                'days' => $days,
            ];
        }

        return $rows;
    }

    /**
     * @return list<array{driver: string, expires_on: string, days: int}>
     */
    private function licences(): array
    {
        $drivers = Driver::query()
            ->whereNull('cancelled_at')
            ->orderBy('licence_expiry')
            ->orderBy('id')
            ->get();

        $rows = [];

        foreach ($drivers as $driver) {
            $days = $this->daysUntil($driver->licence_expiry->toDateString());

            if (! in_array($days, self::DOCUMENT_AND_LICENCE_DAYS, true)) {
                continue;
            }

            $rows[] = [
                'driver' => $driver->name,
                'expires_on' => $driver->licence_expiry->toDateString(),
                'days' => $days,
            ];
        }

        return $rows;
    }

    private function daysUntil(string $expiresOn): int
    {
        $today = Carbon::now(config('app.business_timezone'))->toDateString();

        return (int) Carbon::parse($today)->diffInDays(Carbon::parse($expiresOn), false);
    }
}
