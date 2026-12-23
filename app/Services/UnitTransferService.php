<?php

namespace App\Services;

use App\Models\RentAudit;
use App\Models\RentRecord;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\UnitTransfer;
use App\Models\User;
use App\Models\UtilityCharge;
use App\Notifications\TenantMovedUnitNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UnitTransferService
{
    public function __construct(
        protected RentGenerationService $rent,
        protected UtilityBillingService $utilities,
        protected TurnoverService $turnovers,
        protected AuditService $audit,
    ) {}

    public function blocker(Tenant $tenant): ?string
    {
        return match (true) {
            ! $tenant->is_active => 'This tenancy has ended, so the tenant cannot be moved.',
            (bool) $tenant->move_in_date?->isFuture() => $tenant->full_name.' has not moved in yet.',
            $tenant->activeMoveOutRequest()->exists() => $tenant->full_name.' has an open notice to vacate. It must be cancelled or rejected before a move.',
            default => null,
        };
    }

    public function earliestDate(Tenant $tenant): Carbon
    {
        return collect([
            now()->subMonthNoOverflow()->startOfMonth(),
            $tenant->move_in_date,
            $tenant->transfers->last()?->moved_on,
        ])->filter()->max()->copy()->startOfDay();
    }

    public function move(Tenant $tenant, Unit $target, array $data, User $actor): UnitTransfer
    {
        return DB::transaction(function () use ($tenant, $target, $data, $actor) {
            $tenant = Tenant::query()->whereKey($tenant->id)->lockForUpdate()->firstOrFail();
            $units = Unit::query()->whereKey([$tenant->unit_id, $target->id])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $from = $units->get($tenant->unit_id);
            $to = $units->get($target->id);
            $movedOn = Carbon::parse($data['moved_on'])->startOfDay();

            if ($blocker = $this->blocker($tenant)) {
                $this->fail('unit_id', $blocker);
            }

            if ($from->is($to)) {
                $this->fail('unit_id', 'The tenant already lives in this unit.');
            }

            if ($to->status !== 'vacant' || $to->tenant()->exists()) {
                $this->fail('unit_id', 'This unit is not vacant.');
            }

            if ($movedOn->isFuture() || $movedOn->lt($this->earliestDate($tenant))) {
                $this->fail('moved_on', 'Choose a date from '.$this->earliestDate($tenant)->format('d M Y').' to today.');
            }

            if (! RentRecord::where('tenant_id', $tenant->id)->where('month', $movedOn->month)->where('year', $movedOn->year)->exists()) {
                $this->rent->generateForTenant($tenant, $movedOn->month, $movedOn->year);
            }

            $this->utilities->closeMeters($tenant, $from, $movedOn->month, $movedOn->year, $data['final_readings'] ?? [], $actor);

            $transfer = UnitTransfer::create([
                'tenant_id' => $tenant->id,
                'from_unit_id' => $from->id,
                'to_unit_id' => $to->id,
                'moved_on' => $movedOn->toDateString(),
                'old_rent' => $from->rent_amount,
                'new_rent' => $to->rent_amount,
                'starting_readings' => $this->startingReadings($to, $data['starting_readings'] ?? []),
                'moved_by' => $actor->id,
            ]);

            $tenant->update(['unit_id' => $to->id, 'property_id' => $to->property_id]);
            $tenant->securityDeposit()->update(['unit_id' => $to->id, 'property_id' => $to->property_id]);
            $tenant = $tenant->fresh();

            $status = $from->status === 'reserved' ? 'reserved' : 'occupied';
            $this->setStatus($to, $status, $actor);

            if (! $from->tenant()->exists()) {
                $this->setStatus($from, 'vacant', $actor);
            }

            $this->rebillLaterMonths($tenant, $to, $movedOn, $actor);
            $this->turnovers->linkIncomingTenant($to->fresh(), $tenant, $actor);

            $this->audit->record(
                'tenant_moved_unit',
                $tenant->full_name.' moved from unit '.$from->unit_number.' to unit '.$to->unit_number.'.',
                ['unit_id' => $from->id, 'rent' => $from->rent_amount],
                ['unit_id' => $to->id, 'rent' => $to->rent_amount, 'moved_on' => $movedOn->toDateString()],
                $tenant,
                $actor
            );

            DB::afterCommit(fn () => $tenant->user?->notify(new TenantMovedUnitNotification($transfer)));

            return $transfer;
        });
    }

    private function rebillLaterMonths(Tenant $tenant, Unit $to, Carbon $movedOn, User $actor): void
    {
        $records = RentRecord::where('tenant_id', $tenant->id)
            ->where(fn ($query) => $query->where('year', '>', $movedOn->year)
                ->orWhere(fn ($same) => $same->where('year', $movedOn->year)->where('month', '>', $movedOn->month)))
            ->lockForUpdate()
            ->get();

        foreach ($records as $record) {
            if ((float) $record->amount_paid > (float) $to->rent_amount) {
                $this->fail('unit_id', $record->periodLabel().' is already paid above the new rent, so the move cannot reprice it. Reverse the extra payment first.');
            }

            $old = $record->only(['unit_id', 'amount_due']);
            $record->fill(['unit_id' => $to->id, 'property_id' => $to->property_id, 'amount_due' => $to->rent_amount]);
            $record->status = $record->effectiveStatus();
            $record->save();

            RentAudit::record('rent_repriced_for_move', $record, $record->only(['unit_id', 'amount_due']), $old, $actor->id);
        }

        $fixed = UtilityCharge::where('tenant_id', $tenant->id)
            ->whereNull('current_reading')
            ->afterPeriod($movedOn->month, $movedOn->year)
            ->get();
        UtilityCharge::whereKey($fixed->modelKeys())->delete();

        $records->concat($fixed)
            ->unique(fn ($item) => $item->year.'-'.$item->month)
            ->each(fn ($item) => $this->utilities->billFixedForTenant($tenant, $item->month, $item->year));
    }

    private function startingReadings(Unit $unit, array $readings): array
    {
        $ids = $this->utilities->meteredUtilities($unit)->modelKeys();

        return collect($readings)
            ->filter(fn ($value, $utilityId) => $value !== null && in_array((int) $utilityId, $ids, true))
            ->all();
    }

    private function setStatus(Unit $unit, string $status, User $actor): void
    {
        $old = $unit->status;

        if ($old === $status) {
            return;
        }

        $unit->update(['status' => $status]);
        $this->audit->record(
            'unit_status_changed',
            'Unit '.$unit->unit_number.' status changed from '.ucfirst($old).' to '.ucfirst($status).' after a tenant moved units.',
            ['status' => $old],
            ['status' => $status],
            $unit,
            $actor
        );
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
