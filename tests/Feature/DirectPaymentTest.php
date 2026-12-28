<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\PaymentAccount;
use App\Models\PaymentSubmission;
use App\Models\Property;
use App\Models\RentRecord;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\CreatesMoveOutScenario;
use Tests\TestCase;

class DirectPaymentTest extends TestCase
{
    use CreatesMoveOutScenario, RefreshDatabase;

    private User $owner;

    private User $user;

    private Tenant $tenant;

    private RentRecord $rent;

    private PaymentAccount $account;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = $this->makeLandlord();
        $this->user = $this->makeTenantUser();
        $property = $this->makeProperty($this->owner);
        $this->tenant = $this->makeTenant($property, $this->makeUnit($property), $this->user);
        $this->rent = $this->rentFor($this->tenant, $property);
        $this->account = $this->accountFor($this->owner);
    }

    private function rentFor(Tenant $tenant, Property $property): RentRecord
    {
        return RentRecord::create([
            'tenant_id' => $tenant->id, 'property_id' => $property->id, 'unit_id' => $tenant->unit_id,
            'amount_due' => 10000, 'amount_paid' => 0, 'due_date' => now()->addDay()->toDateString(),
            'status' => 'pending', 'month' => now()->month, 'year' => now()->year,
        ]);
    }

    private function accountFor(User $landlord, array $data = []): PaymentAccount
    {
        return PaymentAccount::create([
            'user_id' => $landlord->id, 'type' => 'till', 'account_name' => 'Owner '.$landlord->id, 'number' => '55'.str_pad((string) $landlord->id, 4, '0', STR_PAD_LEFT), ...$data,
        ]);
    }

    private function submit(array $data = [], ?User $as = null, ?RentRecord $rent = null)
    {
        return $this->actingAs($as ?? $this->user)->post(route('tenant.pay.submit', $rent ?? $this->rent), [
            'payment_account_id' => $this->account->id, 'amount' => 10000,
            'reference' => 'tlo4abc123', 'payment_date' => now()->toDateString(), ...$data,
        ]);
    }

    private function submitted(array $data = []): PaymentSubmission
    {
        $this->submit($data)->assertSessionHasNoErrors()->assertRedirect(route('tenant.payments'));

        return PaymentSubmission::latest('id')->first();
    }

    public function test_landlord_adds_details_and_only_their_tenants_see_them(): void
    {
        $other = $this->accountFor($this->makeLandlord());

        $this->actingAs($this->owner)->post(route('landlord.payment-accounts.store'), [
            'type' => 'bank', 'account_name' => 'Jane', 'number' => '0112 233 445', 'bank_name' => 'Equity', 'current_password' => 'password',
        ])->assertSessionHasNoErrors()->assertRedirect(route('landlord.payment-accounts.index'));
        $this->get(route('landlord.payment-accounts.index'))->assertOk()->assertSee('0112233445')->assertDontSee($other->number);

        $this->actingAs($this->user)->get(route('tenant.pay', $this->rent))->assertOk()
            ->assertSee('Till '.$this->account->number)->assertSee('0112233445')->assertDontSee($other->number);
    }

    public function test_landlord_can_offer_every_payment_option_together(): void
    {
        $this->actingAs($this->owner);
        $save = fn (array $data) => $this->post(route('landlord.payment-accounts.store'), ['account_name' => 'Jane', 'current_password' => 'password', ...$data]);

        $save(['type' => 'mpesa_number', 'number' => '0712 345 678'])->assertSessionHasNoErrors();
        $save(['type' => 'pochi', 'number' => '0722 345 678'])->assertSessionHasNoErrors();
        $save(['type' => 'paybill', 'number' => '247247', 'account_reference' => 'A1'])->assertSessionHasNoErrors();
        $save(['type' => 'bank', 'number' => '0112233445', 'bank_name' => 'Equity'])->assertSessionHasNoErrors();
        $save(['type' => 'pochi', 'number' => '247247'])->assertSessionHasErrors('number');

        $this->actingAs($this->user)->get(route('tenant.pay', $this->rent))->assertOk()
            ->assertSee('Till '.$this->account->number)->assertSee('M-Pesa 0712345678')->assertSee('Pochi 0722345678')
            ->assertSee('Paybill 247247, account A1')->assertSee('Equity, account 0112233445');

        $pochi = PaymentAccount::where('type', 'pochi')->sole();
        $this->assertSame('mpesa', $this->submitted(['payment_account_id' => $pochi->id])->method);
    }

    public function test_details_for_one_property_stay_with_that_property(): void
    {
        $other = $this->makeProperty($this->owner);
        $other->update(['name' => 'Second Building']);
        $foreign = $this->makeProperty($this->makeLandlord());
        $this->actingAs($this->owner);
        $data = ['type' => 'till', 'account_name' => 'Jane', 'number' => '777888', 'current_password' => 'password'];

        $this->post(route('landlord.payment-accounts.store'), [...$data, 'property_id' => $foreign->id])->assertSessionHasErrors('property_id');
        $this->post(route('landlord.payment-accounts.store'), [...$data, 'property_id' => $other->id])->assertSessionHasNoErrors();
        $this->get(route('landlord.payment-accounts.index'))->assertOk()->assertSee('Second Building')->assertSee('All properties')->assertDontSee('have no payment details');
        $second = PaymentAccount::where('number', '777888')->sole();

        $this->actingAs($this->user)->get(route('tenant.pay', $this->rent))->assertOk()->assertSee($this->account->number)->assertDontSee('777888');
        $this->submit(['payment_account_id' => $second->id])->assertSessionHasErrors('payment_account_id');

        $otherUser = $this->makeTenantUser();
        $otherRent = $this->rentFor($this->makeTenant($other, $this->makeUnit($other), $otherUser), $other);
        $this->actingAs($otherUser)->get(route('tenant.pay', $otherRent))->assertOk()->assertSee('777888')->assertSee($this->account->number);
        $this->submit(['payment_account_id' => $second->id], $otherUser, $otherRent)->assertSessionHasNoErrors();

        $this->account->update(['is_active' => false]);
        $this->actingAs($this->owner)->get(route('landlord.payment-accounts.index'))->assertSee('Tenants at '.$this->tenant->property->name.' have no payment details');
    }

    public function test_details_for_an_archived_property_can_still_be_edited(): void
    {
        $archived = $this->makeProperty($this->owner);
        $this->account->update(['property_id' => $archived->id]);
        $archived->delete();
        $data = ['type' => 'till', 'account_name' => 'Jane', 'number' => '777888', 'current_password' => 'password'];
        $this->actingAs($this->owner);

        $this->get(route('landlord.payment-accounts.edit', $this->account))->assertOk()->assertSee('(archived)');
        $this->put(route('landlord.payment-accounts.update', $this->account), [...$data, 'property_id' => $archived->id])->assertSessionHasNoErrors();
        $this->put(route('landlord.payment-accounts.update', $this->account), $data)->assertSessionHasNoErrors();
        $this->assertSame($archived->id, $this->account->fresh()->property_id);
        $this->post(route('landlord.payment-accounts.store'), [...$data, 'property_id' => $archived->id])->assertSessionHasErrors('property_id');
        $this->put(route('landlord.payment-accounts.update', $this->account), [...$data, 'property_id' => ''])->assertSessionHasNoErrors();
        $this->assertNull($this->account->fresh()->property_id);
    }

    public function test_saving_details_needs_the_password_and_valid_fields(): void
    {
        $this->actingAs($this->owner);
        $data = ['type' => 'paybill', 'account_name' => 'Jane', 'number' => '247247', 'account_reference' => 'A1'];

        $this->post(route('landlord.payment-accounts.store'), [...$data, 'current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->post(route('landlord.payment-accounts.store'), [...$data, 'account_reference' => '', 'current_password' => 'password'])->assertSessionHasErrors('account_reference');
        $this->post(route('landlord.payment-accounts.store'), [...$data, 'type' => 'mpesa_number', 'current_password' => 'password'])->assertSessionHasErrors('number');
        $this->put(route('landlord.payment-accounts.update', $this->account), $data)->assertSessionHasErrors('current_password');
        $this->assertSame(1, PaymentAccount::count());
    }

    public function test_landlord_cannot_touch_another_landlords_details(): void
    {
        $this->actingAs($this->makeLandlord());

        $this->get(route('landlord.payment-accounts.edit', $this->account))->assertForbidden();
        $this->put(route('landlord.payment-accounts.update', $this->account), [])->assertForbidden();
        $this->delete(route('landlord.payment-accounts.destroy', $this->account))->assertForbidden();
        $this->assertModelExists($this->account);
    }

    public function test_submission_waits_and_confirmation_credits_rent_once(): void
    {
        $submission = $this->submitted(['amount' => 4000]);

        $this->assertSame('TLO4ABC123', $submission->reference);
        $this->assertSame(0, Payment::count());
        $this->assertEquals(0, $this->rent->fresh()->amount_paid);
        $this->assertSame(1, $this->owner->notifications()->count());
        $this->get(route('tenant.payments'))->assertOk()->assertSee('Waiting for landlord');
        $this->get(route('tenant.pay', $this->rent))->assertOk()->assertSee('4,000.00');

        $this->actingAs($this->owner)->get(route('landlord.payment-submissions.index'))->assertOk()->assertSee('TLO4ABC123');
        $this->post(route('landlord.payment-submissions.confirm', $submission))->assertSessionHasNoErrors();
        $this->post(route('landlord.payment-submissions.confirm', $submission))->assertSessionHasErrors('payment');
        $this->post(route('landlord.payment-submissions.reject', $submission), ['rejection_reason' => 'Late'])->assertSessionHasErrors('payment');

        $payment = Payment::sole();
        $this->assertSame(['TLO4ABC123', 'mpesa', 'tenant', $this->owner->id], [$payment->reference, $payment->method, $payment->source, $payment->recorded_by]);
        $this->assertEquals(4000, $this->rent->fresh()->amount_paid);
        $this->assertSame($payment->id, $submission->fresh()->payment_id);
        $this->assertSame(1, $this->user->notifications()->count());
        $this->get(route('landlord.payment-submissions.index', ['status' => 'confirmed']))->assertOk()->assertSee('Confirmed by landlord');
    }

    public function test_overpayment_is_held_as_credit(): void
    {
        $submission = $this->submitted(['amount' => 12000]);
        $this->actingAs($this->owner)->post(route('landlord.payment-submissions.confirm', $submission));

        $this->assertSame('paid', $this->rent->fresh()->status);
        $this->assertEquals(2000, Payment::sole()->unallocated_amount);
    }

    public function test_rejection_needs_a_reason_credits_nothing_and_allows_resubmission(): void
    {
        $submission = $this->submitted();
        $this->actingAs($this->owner);

        $this->post(route('landlord.payment-submissions.reject', $submission))->assertSessionHasErrors('rejection_reason');
        $this->post(route('landlord.payment-submissions.reject', $submission), ['rejection_reason' => 'Not in my account'])->assertSessionHasNoErrors();
        $this->assertSame(0, Payment::count());

        $this->actingAs($this->user)->get(route('tenant.payments'))->assertSee('Not in my account');
        $this->submitted();
        $this->assertSame(2, PaymentSubmission::count());
    }

    public function test_a_code_cannot_be_used_twice(): void
    {
        $this->submitted();
        $this->submit(['reference' => 'TLO4 ABC123'])->assertSessionHasErrors('reference');

        Payment::create(['tenant_id' => $this->tenant->id, 'amount' => 1, 'payment_date' => now(), 'reference' => 'old4abc123', 'method' => 'mpesa', 'source' => 'landlord']);
        $this->submit(['reference' => 'OLD4ABC123'])->assertSessionHasErrors('reference');
        $this->assertSame(1, PaymentSubmission::count());
    }

    public function test_confirming_a_code_already_recorded_by_hand_changes_nothing(): void
    {
        $submission = $this->submitted();
        Payment::create(['tenant_id' => $this->tenant->id, 'amount' => 10000, 'payment_date' => now(), 'reference' => 'TLO4ABC123', 'method' => 'mpesa', 'source' => 'landlord']);

        $this->actingAs($this->owner)->post(route('landlord.payment-submissions.confirm', $submission))->assertSessionHasErrors('reference');
        $this->assertTrue($submission->fresh()->isPending());
        $this->assertSame(1, Payment::count());
    }

    public function test_submission_input_is_checked(): void
    {
        $foreign = $this->accountFor($this->makeLandlord());
        $hidden = $this->accountFor($this->owner, ['is_active' => false]);

        $this->submit(['payment_account_id' => $foreign->id])->assertSessionHasErrors('payment_account_id');
        $this->submit(['payment_account_id' => $hidden->id])->assertSessionHasErrors('payment_account_id');
        $this->submit(['reference' => 'SHORT'])->assertSessionHasErrors('reference');
        $this->submit(['amount' => 0])->assertSessionHasErrors('amount');
        $this->submit(['payment_date' => now()->addDays(3)->toDateString()])->assertSessionHasErrors('payment_date');
        $this->assertSame(0, PaymentSubmission::count());
    }

    public function test_other_tenants_and_landlords_are_kept_out(): void
    {
        $this->submit([], $this->makeTenantUser())->assertForbidden();
        $submission = $this->submitted();

        $this->actingAs($this->makeLandlord());
        $this->get(route('landlord.payment-submissions.index'))->assertOk()->assertDontSee('TLO4ABC123');
        $this->post(route('landlord.payment-submissions.confirm', $submission))->assertForbidden();
        $this->post(route('landlord.payment-submissions.reject', $submission), ['rejection_reason' => 'x'])->assertForbidden();
        $this->actingAs($this->user)->post(route('landlord.payment-submissions.confirm', $submission))->assertForbidden();
        $this->assertTrue($submission->fresh()->isPending());
    }

    public function test_changing_or_removing_details_keeps_what_the_tenant_paid_to(): void
    {
        $submission = $this->submitted();
        $paidTo = $submission->paid_to;
        $this->actingAs($this->owner)->delete(route('landlord.payment-accounts.destroy', $this->account))->assertRedirect();

        $this->assertSame($paidTo, $submission->fresh()->paid_to);
        $this->actingAs($this->user)->get(route('tenant.pay', $this->rent))->assertOk()->assertSee('has not added payment details');
    }

    public function test_mpesa_prompt_can_be_switched_off_and_on(): void
    {
        config(['payments.stk_enabled' => false]);
        $data = ['phone' => '0712345678', 'amount' => 100];
        $this->actingAs($this->user)->post(route('tenant.pay.initiate', $this->rent), $data)->assertNotFound();
        $this->get(route('tenant.pay', $this->rent))->assertOk()->assertDontSee('Pay now via M-Pesa');

        config(['payments.stk_enabled' => true]);
        $this->get(route('tenant.pay', $this->rent))->assertOk()->assertSee('Pay now via M-Pesa');
        $this->actingAs($this->owner)->get(route('landlord.payment-accounts.index'))->assertOk()->assertSee('M-Pesa Payments');
    }

    public function test_disabled_methods_are_not_offered(): void
    {
        config(['payments.methods_enabled' => ['cash', 'bank_transfer']]);

        $this->actingAs($this->user)->get(route('tenant.pay', $this->rent))->assertOk()->assertDontSee($this->account->number);
        $this->submit()->assertSessionHasErrors('payment_account_id');
    }

    public function test_edit_page_renders_and_saves(): void
    {
        $this->actingAs($this->owner)->get(route('landlord.payment-accounts.edit', $this->account))->assertOk();
        $this->put(route('landlord.payment-accounts.update', $this->account), [
            'type' => 'till', 'account_name' => 'New', 'number' => '654321', 'is_active' => 0, 'current_password' => 'password',
        ])->assertSessionHasNoErrors();
        $this->assertFalse($this->account->fresh()->is_active);
        $this->assertSame('654321', $this->account->fresh()->number);
    }
}
