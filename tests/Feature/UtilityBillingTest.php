<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\RentRecord;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Models\Utility;
use App\Models\UtilityCharge;
use App\Services\RentGenerationService;
use App\Services\RentStatusService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\CreatesMoveOutScenario;
use Tests\TestCase;

class UtilityBillingTest extends TestCase
{
    use CreatesMoveOutScenario, RefreshDatabase;

    private User $owner;

    private User $user;

    private Property $property;

    private Unit $unit;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-15 10:00:00');
        $this->owner = $this->makeLandlord();
        $this->user = $this->makeTenantUser();
        $this->property = $this->makeProperty($this->owner);
        $this->unit = $this->makeUnit($this->property);
        $this->tenant = $this->makeTenant($this->property, $this->unit, $this->user);
    }

    private function utility(string $type = Utility::TYPE_METERED, float $rate = 150, string $name = 'Water', bool $attach = true): Utility
    {
        $utility = $this->property->utilities()->create(['name' => $name, 'billing_type' => $type, 'rate' => $rate]);

        if ($attach) {
            $utility->units()->attach($this->unit);
        }

        return $utility;
    }

    private function reading(Utility $utility, $current, $previous = null, string $period = '2026-12', ?User $as = null)
    {
        $route = $as?->isCaretaker() ? 'caretaker.meter-readings.store' : 'landlord.utility-charges.store';

        return $this->actingAs($as ?? $this->owner)->post(route($route, $this->property), [
            'period' => $period,
            'readings' => [$utility->id => [$this->unit->id => compact('current', 'previous')]],
        ]);
    }

    public function test_landlord_adds_a_named_utility_for_chosen_units_only(): void
    {
        $other = $this->property->units()->create(['unit_number' => 'B2', 'rent_amount' => 9000, 'status' => 'occupied']);

        $this->actingAs($this->owner)->post(route('landlord.properties.utilities.store', $this->property), [
            'name' => 'Borehole levy', 'billing_type' => 'fixed', 'rate' => 250, 'units' => [$this->unit->id],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $utility = Utility::sole();
        $this->assertSame([$this->unit->id], $utility->units->modelKeys());
        $this->makeTenant($this->property, $other, null, 'Other Person');

        app(RentGenerationService::class)->generate(12, 2026);

        $this->assertSame([$this->tenant->id], UtilityCharge::pluck('tenant_id')->all());
    }

    public function test_units_of_another_property_are_rejected(): void
    {
        $foreign = $this->makeUnit($this->makeProperty($this->makeLandlord()));

        $this->actingAs($this->owner)->post(route('landlord.properties.utilities.store', $this->property), [
            'name' => 'Water', 'billing_type' => 'metered', 'rate' => 150, 'units' => [$foreign->id],
        ])->assertSessionHasErrors('units.0');
    }

    public function test_fixed_charges_are_billed_once_with_rent_and_do_not_change_rent_totals(): void
    {
        $this->utility(Utility::TYPE_FIXED, 300, 'Garbage');
        $this->utility(Utility::TYPE_METERED);

        app(RentGenerationService::class)->generate(12, 2026);
        app(RentGenerationService::class)->generate(12, 2026);

        $charge = UtilityCharge::sole();
        $this->assertSame('300.00', $charge->amount);
        $this->assertSame('10000.00', RentRecord::sole()->amount_due);
        $this->assertEquals(10000, app(RentStatusService::class)->summary($this->tenant)['outstanding']);
    }

    public function test_fixed_charges_skip_months_before_the_utility_existed_and_disabled_utilities(): void
    {
        $utility = $this->utility(Utility::TYPE_FIXED, 300, 'Garbage');
        app(RentGenerationService::class)->generate(11, 2026);
        $utility->update(['is_active' => false]);
        app(RentGenerationService::class)->generate(12, 2026);

        $this->assertSame(0, UtilityCharge::count());
    }

    public function test_metered_charge_uses_the_landlords_rate_and_carries_the_reading_forward(): void
    {
        $utility = $this->utility();

        $this->reading($utility, 110, 100, '2026-11')->assertSessionHasNoErrors();
        $this->reading($utility, 122.5)->assertSessionHasNoErrors();

        $december = UtilityCharge::forPeriod(12, 2026)->sole();
        $this->assertSame('110.000', $december->previous_reading);
        $this->assertSame('1875.00', $december->amount);

        $utility->update(['rate' => 200]);
        $this->assertSame('1875.00', $december->fresh()->amount);
    }

    public function test_bad_readings_are_refused(): void
    {
        $utility = $this->utility();
        $key = "readings.{$utility->id}.{$this->unit->id}";

        $this->reading($utility, 50)->assertSessionHasErrors("{$key}.previous");
        $this->reading($utility, 50, 60)->assertSessionHasErrors("{$key}.current");
        $this->reading($utility, 70, 60, '2027-01')->assertSessionHasErrors('period');
        $this->reading($utility, 70, 60)->assertSessionHasNoErrors();
        $this->reading($utility, 80, 70)->assertSessionHasErrors("{$key}.current");
        $this->reading($utility, 60, 50, '2026-11')->assertSessionHasErrors("{$key}.current");
        $this->assertSame(1, UtilityCharge::count());
    }

    public function test_one_bad_reading_saves_nothing(): void
    {
        $water = $this->utility();
        $power = $this->utility(Utility::TYPE_METERED, 25, 'Electricity');

        $this->actingAs($this->owner)->post(route('landlord.utility-charges.store', $this->property), [
            'period' => '2026-12',
            'readings' => [
                $water->id => [$this->unit->id => ['previous' => 1, 'current' => 5]],
                $power->id => [$this->unit->id => ['previous' => 9, 'current' => 5]],
            ],
        ])->assertSessionHasErrors();

        $this->assertSame(0, UtilityCharge::count());
    }

    public function test_a_new_tenant_is_not_billed_from_the_last_tenants_reading(): void
    {
        $utility = $this->utility();
        $this->reading($utility, 110, 100, '2026-11');
        $this->tenant->update(['is_active' => false, 'move_out_date' => '2026-11-30']);
        $new = $this->makeTenant($this->property, $this->unit, null, 'New Person');

        $this->reading($utility, 130)->assertSessionHasErrors("readings.{$utility->id}.{$this->unit->id}.previous");
        $this->reading($utility, 130, 125)->assertSessionHasNoErrors();

        $this->assertSame('750.00', $new->utilityCharges()->sole()->amount);
    }

    public function test_assigned_caretaker_records_readings_but_cannot_bill_fixed_or_change_the_previous_reading(): void
    {
        $caretaker = $this->makeCaretaker();
        $this->property->caretakers()->attach($caretaker);
        $utility = $this->utility();
        $garbage = $this->utility(Utility::TYPE_FIXED, 300, 'Garbage');
        $this->reading($utility, 110, 100, '2026-11');

        $this->actingAs($caretaker)->get(route('caretaker.meter-readings.index'))->assertOk()->assertSee('Water')->assertDontSee('Garbage');
        $this->actingAs($caretaker)->post(route('caretaker.meter-readings.store', $this->property), [
            'period' => '2026-12',
            'readings' => [$utility->id => [$this->unit->id => ['previous' => 5, 'current' => 120]]],
            'fixed' => [$garbage->id => [$this->unit->id]],
        ])->assertSessionHasNoErrors();

        $charge = UtilityCharge::forPeriod(12, 2026)->sole();
        $this->assertSame('110.000', $charge->previous_reading);
        $this->assertSame($caretaker->id, $charge->recorded_by);
        $this->actingAs($caretaker)->delete(route('landlord.utility-charges.destroy', $charge))->assertForbidden();
    }

    public function test_outsiders_are_blocked(): void
    {
        $utility = $this->utility();
        $this->reading($utility, 110, 100);
        $charge = UtilityCharge::sole();
        $stranger = $this->makeLandlord();

        $this->reading($utility, 120, null, '2026-12', $this->makeCaretaker())->assertForbidden();
        $this->reading($utility, 120, null, '2026-12', $stranger)->assertForbidden();
        $this->actingAs($stranger)->get(route('landlord.properties.utilities.index', $this->property))->assertForbidden();
        $this->actingAs($stranger)->get(route('landlord.utilities.index', ['property_id' => $this->property->id]))->assertNotFound();
        $this->actingAs($stranger)->get(route('landlord.utilities.edit', $utility))->assertForbidden();
        $this->actingAs($stranger)->put(route('landlord.utilities.update', $utility), [])->assertForbidden();
        $this->actingAs($stranger)->delete(route('landlord.utilities.destroy', $utility))->assertForbidden();
        $this->actingAs($stranger)->delete(route('landlord.utility-charges.destroy', $charge))->assertForbidden();
    }

    public function test_landlord_removes_a_mistake_starting_with_the_latest_reading(): void
    {
        $utility = $this->utility();
        $this->reading($utility, 110, 100, '2026-11');
        $this->reading($utility, 120);
        [$november, $december] = UtilityCharge::orderBy('month')->get()->all();

        $this->delete(route('landlord.utility-charges.destroy', $november))->assertSessionHas('error');
        $this->delete(route('landlord.utility-charges.destroy', $december))->assertSessionHas('success');
        $this->assertDatabaseHas('audit_logs', ['action' => 'utility_charge_removed']);
        $this->reading($utility, 118)->assertSessionHasNoErrors();
        $this->assertSame('1200.00', UtilityCharge::forPeriod(12, 2026)->sole()->amount);
    }

    public function test_a_billed_utility_keeps_its_type_and_cannot_be_deleted(): void
    {
        $utility = $this->utility();
        $this->reading($utility, 110, 100);

        $this->delete(route('landlord.utilities.destroy', $utility))->assertSessionHas('error');
        $this->put(route('landlord.utilities.update', $utility), [
            'name' => 'Water', 'billing_type' => 'fixed', 'rate' => 100, 'units' => [$this->unit->id],
        ])->assertSessionHasErrors('billing_type');
        $this->put(route('landlord.utilities.update', $utility), [
            'name' => 'Water', 'billing_type' => 'metered', 'rate' => 180, 'is_active' => 0,
        ])->assertSessionHasNoErrors();

        $this->assertFalse($utility->fresh()->is_active);
        $this->actingAs($this->owner)->get(route('landlord.utilities.index'))->assertOk()->assertSee('1,500.00');
    }

    public function test_landlord_bills_only_ticked_fixed_charges(): void
    {
        $garbage = $this->utility(Utility::TYPE_FIXED, 300, 'Garbage');
        $this->utility(Utility::TYPE_FIXED, 500, 'Security');

        $this->actingAs($this->owner)->post(route('landlord.utility-charges.store', $this->property), [
            'period' => '2026-12', 'fixed' => [$garbage->id => [$this->unit->id]],
        ])->assertSessionHas('success');

        $this->assertSame('Garbage', UtilityCharge::sole()->name);
    }

    public function test_pages_show_utilities_only_where_they_apply(): void
    {
        $this->actingAs($this->user)->get(route('tenant.dashboard'))->assertOk()->assertDontSee('Total billed');
        $this->actingAs($this->owner)->get(route('landlord.utilities.index'))->assertOk()->assertSee('No utilities are set up here');

        $utility = $this->utility();
        $this->reading($utility, 110, 100);
        RentRecord::create([
            'tenant_id' => $this->tenant->id, 'property_id' => $this->property->id, 'unit_id' => $this->unit->id,
            'amount_due' => 10000, 'due_date' => '2026-12-03', 'month' => 12, 'year' => 2026,
        ]);

        $this->get(route('landlord.properties.utilities.index', $this->property))->assertOk()->assertSee('Water');
        $this->get(route('landlord.utilities.edit', $utility))->assertOk();
        $this->get(route('landlord.tenants.show', $this->tenant))->assertOk()->assertSee('Utility charges');
        $this->actingAs($this->user)->get(route('tenant.dashboard'))->assertOk()->assertSee('100 to 110')->assertSee('11,500.00');

        $this->tenant->update(['is_active' => false, 'move_out_date' => '2026-12-15']);
        $this->get(route('tenant.payments'))->assertOk()->assertSee('Utility charges')->assertSee('1,500.00');
    }
}
