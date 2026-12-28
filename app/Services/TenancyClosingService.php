<?php

namespace App\Services;

use App\Models\MoveOutRequest;
use App\Models\MpesaPayment;
use App\Models\PaymentReversal;
use App\Models\PaymentSubmission;
use App\Models\RentAudit;
use App\Models\RentRecord;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Models\UtilityCharge;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TenancyClosingService
{
    public function __construct(
        protected RentGenerationService $rent,
        protected RentAllocationService $allocation,
        protected UtilityBillingService $utilities,
        protected AuditService $audit,
    ) {}

    public function blocker(Tenant $tenant): ?string
    {
        return match (true) {
            ! $tenant->is_active => 'This tenancy has already ended.',
            PaymentSubmission::where('tenant_id', $tenant->id)->where('status', PaymentSubmission::STATUS_PENDING)->exists() => $tenant->full_name.' has sent a payment that is waiting for you. Confirm or reject it first.',
            PaymentReversal::where('status', PaymentReversal::STATUS_PENDING)->whereHas('payment', fn ($query) => $query->where('tenant_id', $tenant->id))->exists() => 'A payment reversal for '.$tenant->full_name.' is waiting for a decision. Approve or reject it first.',
            default => null,
        };
    }

    public function review(Tenant $tenant, ?string $movedOutOn, ?MoveOutRequest $notice = null): object
    {
        DB::beginTransaction();

        try {
            return $this->settle($tenant->fresh(), $this->closingDate($movedOutOn), $notice);
        } finally {
            DB::rollBack();
        }
    }

    public function close(Tenant $tenant, array $data, User $actor, ?MoveOutRequest $notice = null): object
    {
        return DB::transaction(function () use ($tenant, $data, $actor, $notice) {
            $tenant = Tenant::query()->whereKey($tenant->id)->lockForUpdate()->firstOrFail();
            $unit = Unit::query()->whereKey($tenant->unit_id)->lockForUpdate()->firstOrFail();
            $date = $this->closingDate($data['moved_out_on'] ?? null);

            if ($blocker = $this->blocker($tenant)) {
                $this->fail('tenancy', $blocker);
            }

            if ($tenant->move_in_date && ! $tenant->move_in_date->isFuture() && $date->lt($tenant->move_in_date)) {
                $this->fail('tenancy', 'The move-out date cannot be before '.$tenant->full_name.' moved in ('.$tenant->move_in_date->format('d M Y').').');
            }

            $this->utilities->closeMeters($tenant, $unit, $date->month, $date->year, $data['final_readings'] ?? [], $actor);

            $review = $this->settle($tenant, $date, $notice, $actor);

            if ($review->outstanding && ($data['acknowledged'] ?? null) !== $review->signature) {
                $this->fail('acknowledged', blank($data['acknowledged'] ?? null)
                    ? 'Confirm that you have seen what is still outstanding.'
                    : 'The amounts changed. Check them and confirm again.');
            }

            $tenant->update([
                'is_active' => false,
                'invited_user_id' => null,
                'move_out_date' => $date->toDateString(),
            ]);

            $review->vacated = ! Tenant::where('unit_id', $unit->id)->where('is_active', true)->exists();

            if ($review->vacated && $unit->status !== 'vacant') {
                $previous = $unit->status;
                $unit->update(['status' => 'vacant']);
                $this->audit->record(
                    'unit_status_changed',
                    'Unit '.$unit->unit_number.' status changed to Vacant when the tenancy ended.',
                    ['status' => $previous],
                    ['status' => 'vacant'],
                    $unit,
                    $actor
                );
            }

            $this->audit->record(
                'tenancy_closed',
                $tenant->full_name.'\'s tenancy of unit '.$unit->unit_number.' ended.',
                [],
                [
                    'move_out_date' => $date->toDateString(),
                    'unpaid_rent' => $review->unpaid,
                    'credit_held' => $review->credit,
                    'deposit_held' => $review->deposit,
                    'rent_cancelled' => $review->cancelled,
                ],
                $tenant,
                $actor
            );

            return $review;
        });
    }

    private function settle(Tenant $tenant, Carbon $date, ?MoveOutRequest $notice, ?User $actor = null): object
    {
        $added = $this->billMonthsAfterNotice($tenant, $date, $notice);
        $cancelled = $this->cancelLaterMonths($tenant, $date, $actor);

        if (config('rent.apply_credit', true)) {
            $this->allocation->applyTenantCredit($tenant);
        }

        $unpaid = round((float) $tenant->rentRecords()->get()->sum(fn ($record) => $record->outstanding()), 2);
        $credit = round($tenant->creditBalance(), 2);
        $deposit = round((float) $tenant->securityDeposit()->first()?->netRefundable(), 2);

        return (object) [
            'date' => $date,
            'unpaid' => $unpaid,
            'credit' => $credit,
            'deposit' => $deposit,
            'added' => $added,
            'cancelled' => $cancelled,
            'outstanding' => $unpaid > 0 || $credit > 0 || $deposit > 0,
            'signature' => sprintf('%.2f/%.2f/%.2f', $unpaid, $credit, $deposit),
        ];
    }

    private function billMonthsAfterNotice(Tenant $tenant, Carbon $date, ?MoveOutRequest $notice): array
    {
        $expected = $tenant->move_out_date ?? $notice?->proposed_move_out_date;

        if (! $expected || ! config('rent.auto_generate', true)) {
            return [];
        }

        $added = [];

        for ($month = $expected->copy()->startOfMonth()->addMonth(); $month->lte($date); $month->addMonth()) {
            $record = $this->rent->generateForTenant($tenant, $month->month, $month->year);

            if ($record?->wasRecentlyCreated) {
                $added[] = $record->periodLabel();
            }
        }

        return $added;
    }

    private function cancelLaterMonths(Tenant $tenant, Carbon $date, ?User $actor): array
    {
        $records = RentRecord::where('tenant_id', $tenant->id)
            ->where(fn ($query) => $query->where('year', '>', $date->year)
                ->orWhere(fn ($same) => $same->where('year', $date->year)->where('month', '>', $date->month)))
            ->orderBy('year')->orderBy('month')
            ->lockForUpdate()
            ->get();
        $cancelled = [];

        foreach ($records as $record) {
            $old = $record->only(['month', 'year', 'amount_due', 'amount_paid']);
            $this->allocation->releaseToCredit($record);
            $kept = (float) $record->amount_paid;

            if ((float) $old['amount_due'] > $kept) {
                $cancelled[] = $record->periodLabel();
            }

            $linked = $kept > 0
                || $record->allocations()->exists()
                || MpesaPayment::where('rent_record_id', $record->id)->exists()
                || PaymentSubmission::where('rent_record_id', $record->id)->exists();

            RentAudit::record('rent_cancelled_after_move_out', $tenant, ['amount_due' => $kept], $old, $actor?->id);

            if ($linked) {
                $record->update(['amount_due' => $kept, 'status' => 'paid']);
            } else {
                $record->delete();
            }
        }

        UtilityCharge::where('tenant_id', $tenant->id)
            ->whereNull('current_reading')
            ->afterPeriod($date->month, $date->year)
            ->delete();

        return $cancelled;
    }

    private function closingDate(?string $date): Carbon
    {
        $date = $date ? Carbon::parse($date)->startOfDay() : today();

        return $date->isFuture() ? today() : $date;
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
