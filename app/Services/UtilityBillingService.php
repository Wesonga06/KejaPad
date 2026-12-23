<?php

namespace App\Services;

use App\Models\Property;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Models\Utility;
use App\Models\UtilityCharge;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UtilityBillingService
{
    public function lines(Property $property, int $month, int $year, bool $meteredOnly = false): Collection
    {
        $periodEnd = $this->periodEnd($month, $year);

        $utilities = $property->utilities()
            ->where('is_active', true)
            ->when($meteredOnly, fn ($query) => $query->where('billing_type', Utility::TYPE_METERED))
            ->with('units.tenant.transfers')
            ->orderBy('name')
            ->get();

        $charges = UtilityCharge::where('property_id', $property->id)
            ->forPeriod($month, $year)
            ->when($meteredOnly, fn ($query) => $query->whereNotNull('current_reading'))
            ->with(['utility', 'tenant', 'unit'])
            ->get();

        $history = UtilityCharge::where('property_id', $property->id)
            ->whereNotNull('current_reading')
            ->beforePeriod($month, $year)
            ->orderBy('year')->orderBy('month')->orderBy('id')
            ->get()
            ->keyBy(fn ($charge) => $charge->utility_id.'-'.$charge->unit_id);

        $seen = [];
        $lines = collect();

        foreach ($utilities as $utility) {
            foreach ($utility->units->sortBy('unit_number', SORT_NATURAL) as $unit) {
                $tenant = $unit->tenant;

                if (! $tenant || $tenant->move_in_date?->gt($periodEnd)) {
                    continue;
                }

                $transfer = $tenant->transferOutDuringOrAfter($month, $year);

                if ($transfer && (! $utility->isMetered() || $transfer->moved_on->gt($periodEnd))) {
                    continue;
                }

                $charge = $charges->first(fn ($c) => $c->utility_id === $utility->id && $c->tenant_id === $tenant->id
                    && (! $utility->isMetered() || $c->unit_id === $unit->id));
                $last = $history->get($utility->id.'-'.$unit->id);

                if ($charge) {
                    $seen[] = $charge->id;
                }

                $lines->push((object) [
                    'utility' => $utility,
                    'unit' => $unit,
                    'tenant' => $tenant,
                    'charge' => $charge,
                    'previous' => $this->carriedReading($tenant, $unit, $utility, $last),
                    'last_known' => $last?->current_reading,
                    'preselected' => $utility->created_at->lte($periodEnd),
                ]);
            }
        }

        foreach ($charges->whereNotIn('id', $seen) as $charge) {
            $lines->push((object) [
                'utility' => $charge->utility,
                'unit' => $charge->unit,
                'tenant' => $charge->tenant,
                'charge' => $charge,
                'previous' => null,
                'last_known' => null,
                'preselected' => false,
            ]);
        }

        return $lines;
    }

    public function billFixedForTenant(Tenant $tenant, int $month, int $year): int
    {
        if (! $tenant->unit || $tenant->move_in_date?->gt($this->periodEnd($month, $year)) || $tenant->transferOutDuringOrAfter($month, $year)) {
            return 0;
        }

        return $tenant->unit->utilities
            ->where('is_active', true)
            ->where('billing_type', Utility::TYPE_FIXED)
            ->filter(fn ($utility) => $utility->created_at->lte($this->periodEnd($month, $year)))
            ->sum(fn ($utility) => $this->billFixed($utility, $tenant, $month, $year) ? 1 : 0);
    }

    public function record(Property $property, int $month, int $year, array $readings, array $fixed, User $actor): int
    {
        return DB::transaction(function () use ($property, $month, $year, $readings, $fixed, $actor) {
            $lines = $this->lines($property, $month, $year)
                ->filter(fn ($line) => $line->charge === null)
                ->keyBy(fn ($line) => $line->utility->id.'-'.$line->unit->id);
            $billed = 0;

            foreach ($readings as $utilityId => $units) {
                foreach ($units as $unitId => $reading) {
                    if (($reading['current'] ?? null) === null) {
                        continue;
                    }

                    $line = $lines->get($utilityId.'-'.$unitId);
                    $field = "readings.{$utilityId}.{$unitId}";

                    if (! $line || ! $line->utility->isMetered()) {
                        $this->fail("{$field}.current", 'This reading was already recorded, or the unit no longer has this utility.');
                    }

                    $this->recordReading($line, $month, $year, $reading, $actor, $field);
                    $billed++;
                }
            }

            foreach ($fixed as $utilityId => $unitIds) {
                foreach ($unitIds as $unitId) {
                    $line = $lines->get($utilityId.'-'.$unitId);

                    if ($line && ! $line->utility->isMetered() && $this->billFixed($line->utility, $line->tenant, $month, $year, $actor)) {
                        $billed++;
                    }
                }
            }

            return $billed;
        });
    }

    public function meteredUtilities(Unit $unit)
    {
        return $unit->utilities()
            ->where('is_active', true)
            ->where('billing_type', Utility::TYPE_METERED)
            ->orderBy('name')
            ->get();
    }

    public function meters(Tenant $tenant, Unit $unit, ?int $month = null, ?int $year = null): Collection
    {
        $month ??= now()->month;
        $year ??= now()->year;

        return $this->meteredUtilities($unit)->map(function ($utility) use ($tenant, $unit, $month, $year) {
            $readings = UtilityCharge::where('utility_id', $utility->id)
                ->where('unit_id', $unit->id)
                ->whereNotNull('current_reading');
            $charge = (clone $readings)->where('tenant_id', $tenant->id)->forPeriod($month, $year)->first();
            $last = (clone $readings)->beforePeriod($month, $year)
                ->orderByDesc('year')->orderByDesc('month')->orderByDesc('id')->first();
            $latest = $readings->orderByDesc('year')->orderByDesc('month')->orderByDesc('id')->first();

            return (object) [
                'utility' => $utility,
                'unit' => $unit,
                'tenant' => $tenant,
                'charge' => $charge,
                'previous' => $charge?->current_reading ?? $this->carriedReading($tenant, $unit, $utility, $last),
                'last_known' => $latest?->current_reading,
            ];
        });
    }

    public function closeMeters(Tenant $tenant, Unit $unit, int $month, int $year, array $readings, User $actor): void
    {
        foreach ($this->meters($tenant, $unit, $month, $year) as $meter) {
            $reading = $readings[$meter->utility->id] ?? [];
            $field = 'final_readings.'.$meter->utility->id;
            $current = $reading['current'] ?? null;

            if ($current === null) {
                if ($meter->previous !== null || ($reading['previous'] ?? null) !== null) {
                    $this->fail("{$field}.current", 'Enter the final '.$meter->utility->name.' reading.');
                }

                continue;
            }

            if (! $meter->charge) {
                $this->recordReading($meter, $month, $year, $reading, $actor, $field);

                continue;
            }

            if ((float) $current < (float) $meter->charge->current_reading) {
                $this->fail("{$field}.current", 'The final reading cannot be lower than the last one ('.UtilityCharge::formatReading($meter->charge->current_reading).').');
            }

            if ($this->hasLaterReading($meter->charge)) {
                $this->fail("{$field}.current", 'A later month already has a reading for this unit.');
            }

            $meter->charge->update([
                'current_reading' => $current,
                'amount' => round(((float) $current - (float) $meter->charge->previous_reading) * (float) $meter->charge->rate, 2),
                'recorded_by' => $actor->id,
            ]);
        }
    }

    private function carriedReading(Tenant $tenant, Unit $unit, Utility $utility, ?UtilityCharge $last): mixed
    {
        $own = $last && $last->tenant_id === $tenant->id ? $last : null;
        $arrival = $tenant->transfers->where('to_unit_id', $unit->id)->last();

        if ($arrival && (! $own || $own->created_at->lt($arrival->created_at))) {
            return $arrival->starting_readings[$utility->id] ?? null;
        }

        return $own?->current_reading;
    }

    public function hasLaterReading(UtilityCharge $charge): bool
    {
        return $charge->isMetered() && UtilityCharge::where('utility_id', $charge->utility_id)
            ->where('unit_id', $charge->unit_id)
            ->whereNotNull('current_reading')
            ->afterPeriod($charge->month, $charge->year)
            ->exists();
    }

    private function recordReading(object $line, int $month, int $year, array $reading, User $actor, string $field): void
    {
        $given = $reading['previous'] ?? null;
        $previous = $actor->isLandlord() ? ($given ?? $line->previous) : ($line->previous ?? $given);
        $current = (float) $reading['current'];

        if ($previous === null) {
            $this->fail("{$field}.previous", 'Enter the starting reading for this tenant.');
        }

        if ($current < (float) $previous) {
            $this->fail("{$field}.current", 'The new reading cannot be lower than the previous one ('.UtilityCharge::formatReading($previous).').');
        }

        $later = UtilityCharge::where('utility_id', $line->utility->id)
            ->where('unit_id', $line->unit->id)
            ->whereNotNull('current_reading')
            ->afterPeriod($month, $year)
            ->exists();

        if ($later) {
            $this->fail("{$field}.current", 'A later month already has a reading for this unit.');
        }

        try {
            $this->createCharge($line->utility, $line->tenant, $line->unit, $month, $year, $actor, [
                'previous_reading' => $previous,
                'current_reading' => $current,
                'amount' => round(($current - (float) $previous) * (float) $line->utility->rate, 2),
            ]);
        } catch (UniqueConstraintViolationException) {
            $this->fail("{$field}.current", 'This reading was already recorded.');
        }
    }

    private function billFixed(Utility $utility, Tenant $tenant, int $month, int $year, ?User $actor = null): bool
    {
        $exists = UtilityCharge::where('utility_id', $utility->id)
            ->where('tenant_id', $tenant->id)
            ->forPeriod($month, $year)
            ->exists();

        if ($exists) {
            return false;
        }

        try {
            $this->createCharge($utility, $tenant, $tenant->unit, $month, $year, $actor, ['amount' => $utility->rate]);
        } catch (UniqueConstraintViolationException) {
            return false;
        }

        return true;
    }

    private function createCharge(Utility $utility, Tenant $tenant, Unit $unit, int $month, int $year, ?User $actor, array $values): UtilityCharge
    {
        return DB::transaction(fn () => UtilityCharge::create($values + [
            'utility_id' => $utility->id,
            'tenant_id' => $tenant->id,
            'property_id' => $utility->property_id,
            'unit_id' => $unit->id,
            'name' => $utility->name,
            'month' => $month,
            'year' => $year,
            'measure' => $utility->isMetered() ? $utility->measure : null,
            'rate' => $utility->rate,
            'recorded_by' => $actor?->id,
        ]));
    }

    private function periodEnd(int $month, int $year): Carbon
    {
        return Carbon::create($year, $month, 1)->endOfMonth();
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
