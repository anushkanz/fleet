<?php

namespace App\Modules\Incidents\Actions;

use App\Models\User;
use App\Modules\Drivers\Models\Driver;
use App\Modules\Expenses\Support\ExpenseLookups;
use App\Modules\History\Actions\RecordHistory;
use App\Modules\Incidents\Enums\ClaimStatus;
use App\Modules\Incidents\Enums\FineIssuedBy;
use App\Modules\Incidents\Enums\FineStatus;
use App\Modules\Incidents\Models\Incident;
use App\Modules\Incidents\Models\IncidentClaim;
use App\Modules\Incidents\Models\IncidentFine;
use App\Modules\Months\Support\MonthLock;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class SaveIncident
{
    public function __construct(
        private readonly RecordHistory $history,
        private readonly ExpenseLookups $lookups,
        private readonly LinkFineExpense $fines,
        private readonly MonthLock $months,
    ) {}

    /**
     * @param  array{date: string, vehicle: string, driver: string, place: string, description: string, police_station: string, files?: list<string>, fine?: array{amount: int, issued_by: string, photo: string, supplier?: string|null, supplier_name?: string|null}|null, claim?: bool, reason?: string|null}  $input
     */
    public function create(array $input, User $user): Incident
    {
        return DB::transaction(function () use ($input, $user): Incident {
            $lock = $this->months->guard($user, [$input['date']], $input['reason'] ?? null);
            $incident = new Incident;
            $this->write($incident, $input);
            $this->syncFiles($incident, $input['files'] ?? []);
            if (is_array($input['fine'] ?? null)) {
                $this->addFine($incident, $input['fine'], $lock['reason']);
            }
            if (($input['claim'] ?? false) === true) {
                $this->addClaim($incident);
            }
            $incident->load($this->relations());
            $this->history->handle('incident', (string) $incident->ulid, 'created', null, $this->snapshot($incident), $lock['reason']);
            $this->months->listChange($user, $lock['months'], 'incident', (string) $incident->ulid, 'created', $lock['reason']);

            return $incident;
        });
    }

    /**
     * @param  array{date: string, vehicle: string, driver: string, place: string, description: string, police_station: string, files?: list<string>, fine?: array{amount: int, issued_by: string, photo: string, supplier?: string|null, supplier_name?: string|null}|null, claim?: bool, reason?: string|null}  $input
     */
    public function update(Incident $incident, array $input, User $user): Incident
    {
        return DB::transaction(function () use ($incident, $input, $user): Incident {
            $incident = Incident::query()->whereKey($incident->id)->lockForUpdate()->firstOrFail();
            $incident->load($this->relations());
            $this->assertEditable($incident);

            $lock = $this->months->guard($user, [$incident->incident_date->toDateString(), $input['date']], $input['reason'] ?? null);
            $old = $this->snapshot($incident);
            $this->write($incident, $input);
            $this->syncFiles($incident, $input['files'] ?? $incident->files->pluck('ulid')->all());
            if (is_array($input['fine'] ?? null)) {
                if ($incident->fine instanceof IncidentFine) {
                    throw ValidationException::withMessages([
                        'fine' => ['This incident already has a fine.'],
                    ]);
                }
                $this->addFine($incident, $input['fine'], $lock['reason']);
            }
            if (($input['claim'] ?? false) === true) {
                if ($incident->claim instanceof IncidentClaim) {
                    throw ValidationException::withMessages([
                        'claim' => ['This incident already has a claim.'],
                    ]);
                }
                $this->addClaim($incident);
            }
            $incident->load($this->relations());
            $this->history->handle('incident', (string) $incident->ulid, 'updated', $old, $this->snapshot($incident), $lock['reason']);
            $this->months->listChange($user, $lock['months'], 'incident', (string) $incident->ulid, 'updated', $lock['reason']);

            return $incident;
        });
    }

    public function payFine(Incident $incident, User $user, ?string $reason = null): Incident
    {
        return $this->changeFine($incident, $user, $reason, function (IncidentFine $fine) use ($reason): void {
            if (! in_array($fine->status, [FineStatus::Open, FineStatus::CourtAppearanceNeeded], true)) {
                throw new ConflictHttpException('This fine cannot be marked paid.');
            }
            $fine->forceFill(['status' => FineStatus::Paid])->save();
            $this->fines->paid($fine, $reason);
        }, 'fine_paid');
    }

    public function courtFine(Incident $incident, User $user, ?string $reason = null): Incident
    {
        return $this->changeFine($incident, $user, $reason, function (IncidentFine $fine): void {
            if ($fine->status !== FineStatus::Open) {
                throw new ConflictHttpException('This fine cannot move to court appearance needed.');
            }
            $fine->forceFill(['status' => FineStatus::CourtAppearanceNeeded])->save();
        }, 'fine_court');
    }

    public function closeFine(Incident $incident, string $details, User $user, ?string $reason = null): Incident
    {
        return $this->changeFine($incident, $user, $reason, function (IncidentFine $fine) use ($details, $reason): void {
            if ($fine->status !== FineStatus::CourtAppearanceNeeded) {
                throw new ConflictHttpException('This fine can be closed without payment only after court appearance is needed.');
            }
            $fine->forceFill([
                'status' => FineStatus::ClosedWithoutPayment,
                'close_details' => $details,
            ])->save();
            $this->fines->closedWithoutPayment($fine, $reason);
        }, 'fine_closed');
    }

    public function claimClaimed(Incident $incident, User $user, ?string $reason = null): Incident
    {
        return $this->changeClaim($incident, $user, $reason, ClaimStatus::Open, ClaimStatus::Claimed, 'claim_claimed');
    }

    public function claimPaid(Incident $incident, User $user, ?string $reason = null): Incident
    {
        return $this->changeClaim($incident, $user, $reason, ClaimStatus::Claimed, ClaimStatus::GotPaid, 'claim_paid');
    }

    public function claimRefused(Incident $incident, User $user, ?string $reason = null): Incident
    {
        return $this->changeClaim($incident, $user, $reason, ClaimStatus::Claimed, ClaimStatus::Refused, 'claim_refused');
    }

    public function cancel(Incident $incident, string $reason, User $user): Incident
    {
        return DB::transaction(function () use ($incident, $reason, $user): Incident {
            $incident = Incident::query()->whereKey($incident->id)->lockForUpdate()->firstOrFail();
            $incident->load($this->relations());

            if ($incident->isCancelled()) {
                throw new ConflictHttpException('This incident is already cancelled.');
            }

            $lock = $this->months->guard($user, [$incident->incident_date->toDateString()], $reason);
            if ($incident->fine instanceof IncidentFine) {
                $this->fines->cancelled($incident->fine, $reason);
            }
            $old = $this->snapshot($incident);
            $incident->forceFill([
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ])->save();
            $incident->load($this->relations());
            $this->history->handle('incident', (string) $incident->ulid, 'cancelled', $old, $this->snapshot($incident), $reason);
            $this->months->listChange($user, $lock['months'], 'incident', (string) $incident->ulid, 'cancelled', $lock['reason']);

            return $incident;
        });
    }

    /** @return array<string, mixed> */
    public function snapshot(Incident $incident): array
    {
        return [
            'date' => $incident->incident_date->toDateString(),
            'vehicle' => $incident->vehicle->ulid,
            'driver' => $incident->driver->ulid,
            'place' => $incident->place,
            'description' => $incident->description,
            'police_station' => $incident->police_station,
            'files' => $incident->files->pluck('ulid')->values()->all(),
            'fine' => $incident->fine === null ? null : [
                'amount' => $incident->fine->amount_cents,
                'issued_by' => $incident->fine->issued_by->value,
                'supplier' => $incident->fine->supplier->ulid,
                'photo' => $incident->fine->photo->ulid,
                'status' => $incident->fine->status->value,
                'close_details' => $incident->fine->close_details,
                'expense' => $incident->fine->expense?->ulid,
            ],
            'claim' => $incident->claim?->status->value,
            'cancelled' => $incident->isCancelled(),
        ];
    }

    /**
     * @param  array{date: string, vehicle: string, driver: string, place: string, description: string, police_station: string}  $input
     */
    private function write(Incident $incident, array $input): void
    {
        $vehicle = $this->lookups->vehicle($input['vehicle']);
        $driver = $this->driver($input['driver']);
        $incident->fill([
            'incident_date' => $input['date'],
            'vehicle_id' => $vehicle->id,
            'driver_id' => $driver->id,
            'place' => $input['place'],
            'description' => $input['description'],
            'police_station' => $input['police_station'],
        ])->save();
    }

    /** @param  list<string>  $fileUlids */
    private function syncFiles(Incident $incident, array $fileUlids): void
    {
        $ids = [];
        foreach ($fileUlids as $ulid) {
            $ids[] = $this->lookups->file($ulid)->id;
        }
        $incident->files()->sync($ids);
    }

    /**
     * @param  array{amount: int, issued_by: string, photo: string, supplier?: string|null, supplier_name?: string|null}  $input
     */
    private function addFine(Incident $incident, array $input, ?string $reason): void
    {
        $photo = $this->lookups->file($input['photo']);
        $supplier = $this->fines->supplier($input);
        $fine = IncidentFine::query()->create([
            'incident_id' => $incident->id,
            'amount_cents' => $input['amount'],
            'issued_by' => FineIssuedBy::from($input['issued_by']),
            'supplier_id' => $supplier->id,
            'photo_file_id' => $photo->id,
            'status' => FineStatus::Open,
        ]);
        $incident->setRelation('fine', $fine);
        $incident->load(['vehicle']);
        $this->fines->created($incident, $fine, $reason);
    }

    private function addClaim(Incident $incident): void
    {
        $claim = IncidentClaim::query()->create([
            'incident_id' => $incident->id,
            'status' => ClaimStatus::Open,
        ]);
        $incident->setRelation('claim', $claim);
    }

    /**
     * @param  callable(IncidentFine): void  $change
     */
    private function changeFine(Incident $incident, User $user, ?string $reason, callable $change, string $action): Incident
    {
        return DB::transaction(function () use ($incident, $user, $reason, $change, $action): Incident {
            $incident = Incident::query()->whereKey($incident->id)->lockForUpdate()->firstOrFail();
            $incident->load($this->relations());
            $this->assertEditable($incident);
            if (! $incident->fine instanceof IncidentFine) {
                throw new ConflictHttpException('This incident has no fine.');
            }

            $lock = $this->months->guard($user, [$incident->incident_date->toDateString()], $reason);
            $old = $this->snapshot($incident);
            $change($incident->fine);
            $incident->load($this->relations());
            $this->history->handle('incident', (string) $incident->ulid, $action, $old, $this->snapshot($incident), $lock['reason']);
            $this->months->listChange($user, $lock['months'], 'incident', (string) $incident->ulid, $action, $lock['reason']);

            return $incident;
        });
    }

    private function changeClaim(
        Incident $incident,
        User $user,
        ?string $reason,
        ClaimStatus $from,
        ClaimStatus $to,
        string $action,
    ): Incident {
        return DB::transaction(function () use ($incident, $user, $reason, $from, $to, $action): Incident {
            $incident = Incident::query()->whereKey($incident->id)->lockForUpdate()->firstOrFail();
            $incident->load($this->relations());
            $this->assertEditable($incident);
            if (! $incident->claim instanceof IncidentClaim) {
                throw new ConflictHttpException('This incident has no claim.');
            }
            if ($incident->claim->status !== $from) {
                throw new ConflictHttpException('This claim cannot move to that status.');
            }

            $lock = $this->months->guard($user, [$incident->incident_date->toDateString()], $reason);
            $old = $this->snapshot($incident);
            $incident->claim->forceFill(['status' => $to])->save();
            $incident->load($this->relations());
            $this->history->handle('incident', (string) $incident->ulid, $action, $old, $this->snapshot($incident), $lock['reason']);
            $this->months->listChange($user, $lock['months'], 'incident', (string) $incident->ulid, $action, $lock['reason']);

            return $incident;
        });
    }

    private function driver(string $ulid): Driver
    {
        $driver = Driver::query()->where('ulid', $ulid)->first();
        if (! $driver instanceof Driver) {
            throw ValidationException::withMessages([
                'driver' => ['Choose a driver.'],
            ]);
        }
        if ($driver->isCancelled()) {
            throw new ConflictHttpException('This driver is cancelled.');
        }

        return $driver;
    }

    private function assertEditable(Incident $incident): void
    {
        if ($incident->isCancelled()) {
            throw new ConflictHttpException('This incident is cancelled.');
        }
    }

    /** @return list<string> */
    private function relations(): array
    {
        return ['vehicle', 'driver', 'files', 'fine.supplier', 'fine.photo', 'fine.expense', 'claim'];
    }
}
