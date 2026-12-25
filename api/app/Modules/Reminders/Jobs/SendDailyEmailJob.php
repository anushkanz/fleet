<?php

namespace App\Modules\Reminders\Jobs;

use App\Models\User;
use App\Modules\Access\Enums\StaffRole;
use App\Modules\Reminders\Models\DailyEmail;
use App\Modules\Reminders\Notifications\DailyEmailNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Notification;

class SendDailyEmailJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @param  array{
     *     missing_invoices: list<array{date: string, vehicle: string, description: string, amount_cents: int}>,
     *     documents: list<array{vehicle: string, type: string, expires_on: string, days: int}>,
     *     licences: list<array{driver: string, expires_on: string, days: int}>,
     *     services: list<array{vehicle: string, plan: string, due_on: string, due_mileage: int, status: string}>,
     *     parts: list<array{vehicle: string, kind: string, position: string, end_on: string, end_mileage: int, status: string}>
     * }  $digest
     */
    public function __construct(
        public int $userId,
        public string $sentOn,
        public array $digest,
    ) {}

    public function handle(): void
    {
        $user = User::query()->find($this->userId);

        if (! $user instanceof User || $user->isDeactivated() || ! $user->hasRole(StaffRole::TransportManager->value)) {
            return;
        }

        $alreadySent = DailyEmail::query()
            ->where('user_id', $user->id)
            ->whereDate('sent_on', $this->sentOn)
            ->exists();

        if ($alreadySent) {
            return;
        }

        Notification::sendNow($user, new DailyEmailNotification($this->digest));

        DailyEmail::query()->create([
            'user_id' => $user->id,
            'sent_on' => $this->sentOn,
        ]);
    }
}
