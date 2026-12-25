<?php

namespace App\Modules\Reports\Support;

use Illuminate\Support\Carbon;

class ReportPeriod
{
    public function __construct(
        public readonly Carbon $from,
        public readonly Carbon $to,
    ) {}

    public static function fromDates(string $from, string $to): self
    {
        return new self(
            Carbon::parse($from, 'Asia/Colombo')->startOfDay(),
            Carbon::parse($to, 'Asia/Colombo')->startOfDay(),
        );
    }

    public function previous(): self
    {
        $days = $this->from->diffInDays($this->to) + 1;
        $previousTo = $this->from->copy()->subDay();

        return new self(
            $previousTo->copy()->subDays($days - 1),
            $previousTo,
        );
    }

    /** @return array{from: string, to: string} */
    public function payload(): array
    {
        return [
            'from' => $this->from->toDateString(),
            'to' => $this->to->toDateString(),
        ];
    }
}
