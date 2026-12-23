<?php

namespace Tests\Feature;

use App\Models\MoveOutRequest;
use App\Models\Property;
use App\Models\RentRecord;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\UnitDocument;
use App\Models\UnitInspection;
use App\Models\UnitTransfer;
use App\Models\User;
use App\Models\Utility;
use App\Models\UtilityCharge;
use App\Services\RentGenerationService;
use App\Services\UnitTimelineService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\CreatesMoveOutScenario;
use Tests\TestCase;

class UnitTransferTest extends TestCase
{
    use CreatesMoveOutScenario, RefreshDatabase;

    private User $owner;

    private User $user;

    private Property $property;

    private Unit $old;

    private Unit $new;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-15 10:00:00');
        $this->owner = $this->makeLandlord();
        $this->user = $this->makeTenantUser();
        $this->property = $this->makeProperty($this->owner);
        $this->old = $this->makeUnit($this->property);
        $this->new = $this->unit('B1', 14000);
        $this->tenant = $this->makeTenant($this->property, $this->old, $this->user);
    }

    private function unit(string $number, float $rent, string $status = 'vacant', ?Property $property = null): Unit
    {
        return ($property ?? $this->property)->units()->create(['unit_number' => $number, 'rent_amount' => $rent, 'status' => $status]);
    }

    private function move(array $data = [], ?User $as = null)
    {
        return $this->actingAs($as ?? $this->owner)->post(route('landlord.tenants.move.store', $this->tenant), $data + [
            'unit_id' => $this->new->id,
            'moved_on' => '2026-12-15',
        ]);
    }

    private function water(): Utility
    {
        $water = $this->property->utilities()->create(['name' => 'Water', 'billing_type' => 'metered', 'rate' => 100]);
        $water->units()->attach([$this->old->id, $this->new->id]);

        return $water;
    }

    private function read(Utility $utility, Unit $unit, array $reading, string $period = '2026-12')
    {
        return $this->actingAs($this->owner)->post(route('landlord.utility-charges.store', $this->property), [
            'period' => $period, 'readings' => [$utility->id => [$unit->id => $reading]],
        ]);
    }

    public function test_the_tenancy_login_and_deposit_follow_the_tenant(): void
    {
        $deposit = $this->makeDeposit($this->tenant, $this->property, $this->old, 10000, 10000);

        $this->move()->assertSessionHasNoErrors()->assertRedirect(route('landlord.tenants.show', $this->tenant));

        $tenant = $this->tenant->fresh();
        $this->assertSame($this->new->id, $tenant->unit_id);
        $this->assertSame($this->user->id, $tenant->user_id);
        $this->assertTrue($tenant->is_active);
        $this->assertSame($this->new->id, $deposit->fresh()->unit_id);
        $this->assertSame('10000.00', $deposit->fresh()->received_amount);
        $this->assertSame('vacant', $this->old->fresh()->status);
        $this->assertSame('occupied', $this->new->fresh()->status);
        $this->assertSame(1, $this->user->notifications()->count());
        $this->actingAs($this->user)->get(route('tenant.dashboard'))->assertOk()->assertSee('B1');
    }

    public function test_old_rent_covers_the_month_and_new_rent_starts_on_the_first(): void
    {
        $this->move()->assertSessionHasNoErrors();
        app(RentGenerationService::class)->generate(12, 2026);
        app(RentGenerationService::class)->generate(1, 2027);
        app(RentGenerationService::class)->generate(11, 2026);

        $rent = RentRecord::orderBy('year')->orderBy('month')->get();
        $this->assertSame(['10000.00', '10000.00', '14000.00'], $rent->pluck('amount_due')->all());
        $this->assertSame([$this->old->id, $this->old->id, $this->new->id], $rent->pluck('unit_id')->all());
    }

    public function test_months_already_billed_ahead_are_repriced(): void
    {
        app(RentGenerationService::class)->generate(12, 2026);
        app(RentGenerationService::class)->generate(1, 2027);
        $january = RentRecord::where('month', 1)->sole();
        $january->update(['amount_paid' => 10000, 'status' => 'paid']);

        $this->move()->assertSessionHasNoErrors();

        $january->refresh();
        $this->assertSame('14000.00', $january->amount_due);
        $this->assertSame('partial', $january->status);
        $this->assertSame('10000.00', RentRecord::where('month', 12)->sole()->amount_due);
    }

    public function test_a_month_overpaid_at_the_new_rent_blocks_the_move(): void
    {
        $this->new->update(['rent_amount' => 8000]);
        app(RentGenerationService::class)->generate(1, 2027);
        RentRecord::where('month', 1)->update(['amount_paid' => 10000, 'status' => 'paid']);

        $this->move()->assertSessionHasErrors('unit_id');
        $this->assertSame($this->old->id, $this->tenant->fresh()->unit_id);
        $this->assertSame(0, UnitTransfer::count());
        $this->assertSame('occupied', $this->old->fresh()->status);
    }

    public function test_water_is_billed_in_both_units_for_the_month_of_the_move(): void
    {
        $water = $this->water();
        $this->read($water, $this->old, ['previous' => 100, 'current' => 110])->assertSessionHasNoErrors();
        $key = "final_readings.{$water->id}.current";

        $this->move()->assertSessionHasErrors($key);
        $this->move(['final_readings' => [$water->id => ['current' => 105]]])->assertSessionHasErrors($key);
        $this->move([
            'final_readings' => [$water->id => ['current' => 115]],
            'starting_readings' => [$water->id => 500],
        ])->assertSessionHasNoErrors();
        $this->read($water, $this->new, ['current' => 504])->assertSessionHasNoErrors();

        $charges = UtilityCharge::orderBy('id')->get();
        $this->assertSame(['1500.00', '400.00'], $charges->pluck('amount')->all());
        $this->assertSame([$this->old->id, $this->new->id], $charges->pluck('unit_id')->all());

        $this->travelTo('2027-01-15');
        $this->read($water, $this->new, ['current' => 510], '2027-01')->assertSessionHasNoErrors();
        $this->assertSame('600.00', UtilityCharge::where('month', 1)->sole()->amount);
    }

    public function test_a_meter_never_read_can_be_skipped_and_is_asked_for_later(): void
    {
        $water = $this->water();

        $this->move()->assertSessionHasNoErrors();

        $this->assertSame(0, UtilityCharge::count());
        $this->read($water, $this->new, ['current' => 9])->assertSessionHasErrors("readings.{$water->id}.{$this->new->id}.previous");
    }

    public function test_fixed_charges_follow_the_same_rule_as_rent(): void
    {
        $garbage = $this->property->utilities()->create(['name' => 'Garbage', 'billing_type' => 'fixed', 'rate' => 300]);
        $garbage->units()->attach($this->old);
        $lift = $this->property->utilities()->create(['name' => 'Lift', 'billing_type' => 'fixed', 'rate' => 700]);
        $lift->units()->attach($this->new);
        app(RentGenerationService::class)->generate(12, 2026);
        app(RentGenerationService::class)->generate(1, 2027);

        $this->move()->assertSessionHasNoErrors();
        app(RentGenerationService::class)->generate(12, 2026);

        $this->assertSame(['Garbage'], UtilityCharge::where('month', 12)->pluck('name')->all());
        $this->assertSame(['Lift'], UtilityCharge::where('month', 1)->pluck('name')->all());
    }

    public function test_moves_that_make_no_sense_are_refused(): void
    {
        $occupied = $this->unit('C1', 9000, 'occupied');
        $foreign = $this->unit('Z1', 9000, 'vacant', $this->makeProperty($this->makeLandlord()));

        $this->move(['unit_id' => $occupied->id])->assertSessionHasErrors('unit_id');
        $this->move(['unit_id' => $foreign->id])->assertSessionHasErrors('unit_id');
        $this->move(['unit_id' => $this->old->id])->assertSessionHasErrors('unit_id');
        $this->move(['moved_on' => '2026-12-16'])->assertSessionHasErrors('moved_on');
        $this->move(['moved_on' => '2026-10-31'])->assertSessionHasErrors('moved_on');
        $this->move([], $this->makeLandlord())->assertForbidden();
        $this->actingAs($this->user)->get(route('landlord.tenants.move.create', $this->tenant))->assertForbidden();

        MoveOutRequest::create([
            'tenant_id' => $this->tenant->id, 'property_id' => $this->property->id, 'unit_id' => $this->old->id,
            'status' => 'submitted', 'submitted_at' => now(), 'proposed_move_out_date' => '2027-02-01',
            'notice_period_months' => 1, 'earliest_permitted_date' => '2027-01-15',
        ]);
        $this->move()->assertSessionHasErrors('unit_id');
        $this->actingAs($this->owner)->get(route('landlord.tenants.move.create', $this->tenant))->assertRedirect()->assertSessionHas('error');

        $this->tenant->update(['is_active' => false]);
        $this->move()->assertSessionHasErrors('unit_id');
        $this->assertSame(0, UnitTransfer::count());
    }

    public function test_both_units_remember_the_move_and_the_old_unit_cannot_be_deleted(): void
    {
        $this->move(['moved_on' => '2026-12-10'])->assertSessionHasNoErrors();

        $timeline = app(UnitTimelineService::class);
        $old = $timeline->build($this->old->fresh(), ['category' => 'tenancy'], $this->owner)->pluck('description');
        $new = $timeline->build($this->new->fresh(), ['category' => 'tenancy'], $this->owner)->pluck('description');
        $this->assertSame(['Jane Doe moved to unit B1.', 'Jane Doe began a tenancy.'], $old->all());
        $this->assertSame(['Jane Doe moved here from unit '.$this->old->unit_number.'.'], $new->all());

        $this->actingAs($this->owner)->get(route('landlord.passport.show', [$this->property, $this->old]))->assertOk()->assertSee('10 Dec 2026');
        $this->delete(route('landlord.units.destroy', [$this->property, $this->old]))->assertSessionHas('error');
        $this->assertModelExists($this->old);
    }

    public function test_tenant_keeps_their_own_records_from_the_old_unit_only(): void
    {
        $inspection = UnitInspection::create([
            'unit_id' => $this->old->id, 'property_id' => $this->property->id, 'tenant_id' => $this->tenant->id,
            'type' => 'move_in', 'status' => 'submitted', 'inspection_date' => '2026-07-01',
            'inspected_by' => $this->owner->id, 'created_by' => $this->owner->id, 'general_notes' => 'Own move-in notes',
        ]);
        $mine = $this->document('My lease', '2026-11-01');
        $this->move()->assertSessionHasNoErrors();
        $later = $this->document('Next tenant lease', '2027-01-20');

        $this->actingAs($this->user)->get(route('tenant.passport.show', ['tab' => 'inspections']))->assertOk()->assertSee($inspection->general_notes);
        $this->get(route('tenant.passport.show', ['tab' => 'documents']))->assertOk()->assertSee('My lease')->assertDontSee('Next tenant lease');
        $this->assertTrue($this->user->can('view', $mine));
        $this->assertFalse($this->user->can('view', $later));
    }

    private function document(string $title, string $date): UnitDocument
    {
        $document = UnitDocument::create([
            'unit_id' => $this->old->id, 'property_id' => $this->property->id, 'uploaded_by' => $this->owner->id,
            'title' => $title, 'type' => 'other', 'disk' => 'local', 'path' => 'documents/missing.pdf',
            'visibility' => UnitDocument::VISIBILITY_TENANT,
        ]);
        $document->forceFill(['created_at' => $date])->save();

        return $document;
    }

    public function test_the_form_lists_vacant_units_and_asks_for_meter_readings(): void
    {
        $this->water();
        $page = route('landlord.tenants.move.create', $this->tenant);

        $this->actingAs($this->owner)->get($page)->assertOk()->assertSee('B1')->assertDontSee('Final readings');
        $this->get($page.'?unit_id='.$this->new->id)->assertOk()->assertSee('Final readings')->assertSee('Starting readings')->assertSee('14,000.00');
    }
}
