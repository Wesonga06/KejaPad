<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\MoveOutRequest;
use App\Models\MpesaPayment;
use App\Models\PaymentAccount;
use App\Models\PaymentSubmission;
use App\Models\Property;
use App\Models\RentRecord;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Models\UtilityCharge;
use App\Services\MoveOutService;
use App\Services\RentAllocationService;
use App\Services\RentGenerationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\CreatesMoveOutScenario;
use Tests\TestCase;

class TenancyClosingTest extends TestCase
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
        $this->travelTo('2027-03-10 09:00:00');
        $this->owner = $this->makeLandlord();
        $this->user = $this->makeTenantUser();
        $this->property = $this->makeProperty($this->owner);
        $this->unit = $this->makeUnit($this->property);
        $this->tenant = $this->makeTenant($this->property, $this->unit, $this->user);
    }

    private function rent(int $month, int $year = 2027): RentRecord
    {
        return app(RentGenerationService::class)->generateForTenant($this->tenant, $month, $year);
    }

    private function pay(float $amount, array $options = [])
    {
        return app(RentAllocationService::class)->recordPayment($this->tenant, $amount, $options);
    }

    private function end(array $data = [])
    {
        return $this->actingAs($this->owner)->patch(route('landlord.tenants.deactivate', $this->tenant), $data);
    }

    private function periods(): array
    {
        return $this->tenant->rentRecords()->orderBy('year')->orderBy('month')->get()->map->only(['month', 'amount_due', 'amount_paid'])->all();
    }

    private function approvedNotice(string $leaving): MoveOutRequest
    {
        $service = app(MoveOutService::class);
        $notice = $service->createRequest($this->tenant, ['proposed_move_out_date' => $leaving], $this->user);

        return $service->transition($notice, MoveOutRequest::STATUS_APPROVED, $this->owner);
    }

    public function test_outstanding_amounts_are_shown_and_must_be_confirmed(): void
    {
        $this->rent(3);
        $this->makeDeposit($this->tenant, $this->property, $this->unit, 10000, 8000);

        $this->actingAs($this->owner)->get(route('landlord.tenants.close', $this->tenant))->assertOk()
            ->assertSee('KES 10,000.00')->assertSee('KES 8,000.00')->assertSee('10000.00/0.00/8000.00');

        $this->end()->assertSessionHasErrors('acknowledged');
        $this->assertTrue($this->tenant->fresh()->is_active);
        $this->assertSame('occupied', $this->unit->fresh()->status);

        $this->pay(4000);
        $this->end(['acknowledged' => '10000.00/0.00/8000.00'])->assertSessionHasErrors(['acknowledged' => 'The amounts changed. Check them and confirm again.']);
        $this->end(['acknowledged' => '6000.00/0.00/8000.00'])->assertSessionHasNoErrors()->assertRedirect(route('landlord.tenants.show', $this->tenant));

        $this->assertFalse($this->tenant->fresh()->is_active);
        $this->assertSame('vacant', $this->unit->fresh()->status);
        $this->assertEquals(6000, $this->tenant->rentRecords()->sole()->outstanding());
        $this->assertEquals(6000, AuditLog::where('action', 'tenancy_closed')->sole()->new_values['unpaid_rent']);
    }

    public function test_looking_at_the_closing_page_changes_nothing(): void
    {
        $this->rent(3);
        $this->rent(4);
        $this->pay(15000);
        $before = $this->periods();

        $this->actingAs($this->owner)->get(route('landlord.tenants.close', $this->tenant))->assertOk()->assertSee('April 2027')->assertSee('KES 5,000.00');

        $this->assertSame($before, $this->periods());
        $this->assertEquals(0, $this->tenant->creditBalance());
    }

    public function test_later_months_are_cancelled_and_advance_payment_clears_older_debt(): void
    {
        $february = $this->rent(2);
        $this->rent(3);
        $april = $this->rent(4);
        $may = $this->rent(5);
        $this->pay(10000, ['policy' => 'manual', 'rent_record_id' => $april->id]);

        $this->end(['moved_out_on' => '2027-03-05', 'acknowledged' => '10000.00/0.00/0.00'])->assertSessionHasNoErrors();

        $this->assertSame([2, 3], $this->tenant->rentRecords()->orderBy('month')->pluck('month')->all());
        $this->assertSame('paid', $february->fresh()->status);
        $this->assertModelMissing($may);
        $this->assertSame('2027-03-05', $this->tenant->fresh()->move_out_date->toDateString());
    }

    public function test_an_advance_payment_with_no_debt_is_kept_as_credit(): void
    {
        $this->rent(3);
        $this->rent(4);
        $this->pay(20000);

        $this->end()->assertSessionHasErrors('acknowledged');
        $this->end(['acknowledged' => '0.00/10000.00/0.00'])->assertSessionHasNoErrors();

        $this->assertEquals(10000, $this->tenant->fresh()->creditBalance());
        $this->assertSame(1, $this->tenant->rentRecords()->count());
    }

    public function test_a_cancelled_month_with_a_started_prompt_is_kept_at_zero(): void
    {
        $april = $this->rent(4);
        $prompt = MpesaPayment::create([
            'tenant_id' => $this->tenant->id, 'rent_record_id' => $april->id, 'phone_number' => '254712345678', 'amount' => 10000,
            'checkout_request_id' => 'ws_1', 'merchant_request_id' => 'm_1', 'status' => 'pending',
        ]);

        $this->end()->assertSessionHasNoErrors();

        $this->assertModelExists($prompt);
        $this->assertEquals(0, $april->fresh()->amount_due);
        $this->assertSame('paid', $april->fresh()->effectiveStatus());
    }

    public function test_a_payment_waiting_for_the_landlord_blocks_closing(): void
    {
        $rent = $this->rent(3);
        $account = PaymentAccount::create(['user_id' => $this->owner->id, 'type' => 'till', 'account_name' => 'Jane', 'number' => '123456']);
        $submission = PaymentSubmission::create([
            'tenant_id' => $this->tenant->id, 'rent_record_id' => $rent->id, 'payment_account_id' => $account->id, 'method' => 'mpesa',
            'paid_to' => 'Till', 'amount' => 10000, 'reference' => 'ABC1234567', 'active_reference' => 'ABC1234567', 'payment_date' => now(), 'status' => 'pending',
        ]);

        $this->end(['acknowledged' => '10000.00/0.00/0.00'])->assertSessionHasErrors('tenancy');
        $this->get(route('landlord.tenants.close', $this->tenant))->assertOk()->assertSee('waiting for you');
        $this->post(route('landlord.payment-submissions.confirm', $submission))->assertSessionHasNoErrors();
        $this->end()->assertSessionHasNoErrors();

        $this->assertFalse($this->tenant->fresh()->is_active);
    }

    public function test_rent_stops_after_the_approved_move_out_month(): void
    {
        $generation = app(RentGenerationService::class);
        $service = app(MoveOutService::class);
        $notice = $service->createRequest($this->tenant, ['proposed_move_out_date' => '2027-04-12'], $this->user);
        $this->assertSame(1, $generation->generate(5, 2027)['created']);

        $service->transition($notice, MoveOutRequest::STATUS_APPROVED, $this->owner);
        $this->assertSame(1, $generation->generate(4, 2027)['created']);
        $this->assertSame(0, $generation->generate(6, 2027)['created']);
        $this->actingAs($this->owner)->get(route('landlord.tenants.show', $this->tenant))->assertOk()->assertSee('Monthly rent stops after April 2027');

        $service->transition($notice->fresh(), MoveOutRequest::STATUS_CANCELLED, $this->owner);
        $this->assertSame(1, $generation->generate(6, 2027)['created']);
    }

    public function test_staying_past_the_notice_date_bills_the_extra_months_on_clearance(): void
    {
        $notice = $this->approvedNotice('2027-04-12');
        $this->rent(3);
        $this->rent(4);
        $this->pay(20000);
        $this->travelTo('2027-06-02 09:00:00');
        app(RentGenerationService::class)->generate(6, 2027);
        $data = ['clearance_decision' => 'cleared', 'actual_move_out_date' => '2027-06-01'];

        $this->actingAs($this->owner)->patch(route('landlord.move-outs.clear', $notice), $data)->assertSessionHasErrors('acknowledged');
        $this->assertSame(MoveOutRequest::STATUS_APPROVED, $notice->fresh()->status);
        $this->assertSame(2, $this->tenant->rentRecords()->count());

        $this->withSession(['_old_input' => $data])->get(route('landlord.move-outs.show', $notice))->assertOk()->assertSee('May 2027, June 2027')->assertSee('20000.00/0.00/0.00');
        $this->patch(route('landlord.move-outs.clear', $notice), [...$data, 'acknowledged' => '20000.00/0.00/0.00'])->assertSessionHasNoErrors();

        $this->assertSame(MoveOutRequest::STATUS_COMPLETED, $notice->fresh()->status);
        $this->assertSame([3, 4, 5, 6], $this->tenant->rentRecords()->orderBy('month')->pluck('month')->all());
    }

    public function test_an_open_notice_sends_the_landlord_to_the_notice(): void
    {
        $notice = $this->approvedNotice('2027-04-12');
        $this->actingAs($this->owner)->get(route('landlord.move-outs.show', $notice))->assertOk()->assertSee('value="2027-03-10"', false);

        $this->actingAs($this->owner)->get(route('landlord.tenants.close', $this->tenant))->assertRedirect(route('landlord.move-outs.show', $notice));
        $this->end()->assertRedirect(route('landlord.move-outs.show', $notice))->assertSessionHas('error');
        $this->assertTrue($this->tenant->fresh()->is_active);
    }

    public function test_a_notice_left_open_on_an_ended_tenancy_can_still_be_completed(): void
    {
        $notice = $this->approvedNotice('2027-04-12');
        $this->tenant->update(['is_active' => false, 'move_out_date' => '2027-03-01']);

        $this->actingAs($this->owner)->get(route('landlord.move-outs.show', $notice))->assertOk()->assertSee('Final clearance');
        $this->patch(route('landlord.move-outs.clear', $notice), ['clearance_decision' => 'cleared', 'actual_move_out_date' => '2027-03-01'])->assertSessionHasNoErrors();

        $this->assertSame(MoveOutRequest::STATUS_COMPLETED, $notice->fresh()->status);
        $this->assertSame('2027-03-01', $this->tenant->fresh()->move_out_date->toDateString());
    }

    public function test_a_final_meter_reading_is_required_when_one_was_recorded(): void
    {
        $water = $this->property->utilities()->create(['name' => 'Water', 'billing_type' => 'metered', 'measure' => 'units', 'rate' => 100]);
        $water->units()->attach($this->unit);
        UtilityCharge::create([
            'utility_id' => $water->id, 'tenant_id' => $this->tenant->id, 'property_id' => $this->property->id, 'unit_id' => $this->unit->id,
            'name' => 'Water', 'month' => 2, 'year' => 2027, 'measure' => 'units', 'rate' => 100, 'previous_reading' => 10, 'current_reading' => 20, 'amount' => 1000,
        ]);

        $this->actingAs($this->owner)->get(route('landlord.tenants.close', $this->tenant))->assertOk()->assertSee('Last reading was 20');
        $this->end()->assertSessionHasErrors('final_readings.'.$water->id.'.current');
        $this->end(['final_readings' => [$water->id => ['current' => 25]]])->assertSessionHasNoErrors();

        $this->assertEquals(500, UtilityCharge::where('month', 3)->sole()->amount);
    }

    public function test_an_ended_tenancy_cannot_be_ended_again_and_dates_are_checked(): void
    {
        $this->end(['moved_out_on' => '2027-03-11'])->assertSessionHasErrors('moved_out_on');
        $this->end(['moved_out_on' => '2020-01-01'])->assertSessionHasErrors('tenancy');
        $this->end(['moved_out_on' => '2027-03-08'])->assertSessionHasNoErrors();
        $this->end()->assertSessionHasErrors('tenancy');
        $this->get(route('landlord.tenants.close', $this->tenant))->assertRedirect(route('landlord.tenants.show', $this->tenant));

        $this->assertSame('2027-03-08', $this->tenant->fresh()->move_out_date->toDateString());
    }

    public function test_other_landlords_cannot_end_the_tenancy(): void
    {
        $this->actingAs($this->makeLandlord());

        $this->get(route('landlord.tenants.close', $this->tenant))->assertForbidden();
        $this->patch(route('landlord.tenants.deactivate', $this->tenant))->assertForbidden();
        $this->assertTrue($this->tenant->fresh()->is_active);
    }
}
