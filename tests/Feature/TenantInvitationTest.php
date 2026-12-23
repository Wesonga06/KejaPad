<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Notifications\TenancyInvitationAnsweredNotification;
use App\Notifications\TenancyInvitationNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Feature\Concerns\CreatesRentScenario;
use Tests\TestCase;

class TenantInvitationTest extends TestCase
{
    use CreatesRentScenario, RefreshDatabase;

    private User $landlord;

    private Property $property;

    private Unit $unit;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->landlord = $this->landlord();
        $this->property = $this->property($this->landlord);
        $this->unit = $this->unit($this->property);
    }

    private function invited(User $user): Tenant
    {
        $tenant = $this->tenant($this->property, $this->unit);
        $tenant->update(['invited_user_id' => $user->id]);

        return $tenant;
    }

    private function addTenant(array $data)
    {
        $this->unit->update(['status' => 'vacant']);

        return $this->actingAs($this->landlord)->post(route('landlord.tenants.store'), $data + [
            'full_name' => 'Asha Tenant',
            'phone' => '0712345678',
            'property_id' => $this->property->id,
            'unit_id' => $this->unit->id,
            'move_in_date' => now()->toDateString(),
            'create_account' => 1,
        ]);
    }

    public function test_adding_a_tenant_with_an_existing_account_sends_an_invitation(): void
    {
        $user = $this->tenantUser();

        $this->addTenant(['email' => strtoupper($user->email)])->assertSessionHasNoErrors();

        $tenant = Tenant::sole();
        $this->assertNull($tenant->user_id);
        $this->assertSame($user->id, $tenant->invited_user_id);
        Notification::assertSentTo($user, TenancyInvitationNotification::class);
        $this->actingAs($user)->get(route('tenant.dashboard'))->assertOk()->assertSee('Is this your home?')->assertSee($this->property->name);
        $this->get(route('tenant.payments'))->assertOk()->assertSee('Is this your home?');
    }

    public function test_a_new_email_still_creates_an_account_and_needs_a_password(): void
    {
        $this->addTenant(['email' => 'new@example.com'])->assertSessionHasErrors('password');
        $this->addTenant([])->assertSessionHasErrors('email');
        $this->assertSame(0, Tenant::count());

        $this->addTenant(['email' => 'new@example.com', 'password' => 'secret-pass', 'password_confirmation' => 'secret-pass'])
            ->assertSessionHasNoErrors();
        $this->assertSame('new@example.com', Tenant::sole()->user->email);
        Notification::assertNothingSent();
    }

    public function test_a_failed_invitation_does_not_leave_a_tenant_behind(): void
    {
        $this->addTenant(['email' => $this->landlord()->email])->assertSessionHasErrors('email');

        $this->assertSame(0, Tenant::count());
        $this->assertSame('vacant', $this->unit->fresh()->status);
    }

    public function test_accepting_links_the_account_and_opens_tenant_pages(): void
    {
        $user = $this->tenantUser();
        $tenant = $this->invited($user);

        $this->actingAs($user)->post(route('tenant.invitations.accept', $tenant))->assertRedirect(route('tenant.dashboard'));

        $tenant->refresh();
        $this->assertSame($user->id, $tenant->user_id);
        $this->assertNull($tenant->invited_user_id);
        Notification::assertSentTo($this->landlord, TenancyInvitationAnsweredNotification::class, fn ($n) => $n->accepted);
        $this->get(route('tenant.payments'))->assertOk()->assertDontSee('linked yet');
        $this->actingAs($this->landlord)->get(route('landlord.tenants.show', $tenant))->assertOk()->assertSee('Linked to');
    }

    public function test_declining_leaves_the_tenancy_unlinked_and_allows_another_invitation(): void
    {
        $user = $this->tenantUser();
        $tenant = $this->invited($user);

        $this->actingAs($user)->post(route('tenant.invitations.decline', $tenant))->assertRedirect();
        $this->assertNull($tenant->fresh()->user_id);
        Notification::assertSentTo($this->landlord, TenancyInvitationAnsweredNotification::class, fn ($n) => ! $n->accepted);

        $this->actingAs($this->landlord)->get(route('landlord.tenants.show', $tenant))->assertSee('was declined');
        $this->post(route('landlord.tenants.invitation.store', $tenant), ['email' => $user->email])->assertSessionHasNoErrors();
        $this->assertSame($user->id, $tenant->fresh()->invited_user_id);
    }

    public function test_only_the_invited_tenant_can_answer(): void
    {
        $tenant = $this->invited($this->tenantUser());

        $this->actingAs($this->tenantUser())->post(route('tenant.invitations.accept', $tenant))->assertForbidden();
        $this->post(route('tenant.invitations.decline', $tenant))->assertForbidden();
        $this->assertNull($tenant->fresh()->user_id);
    }

    public function test_only_the_owner_can_invite_or_cancel(): void
    {
        $user = $this->tenantUser();
        $tenant = $this->invited($user);

        $this->actingAs($this->landlord())->post(route('landlord.tenants.invitation.store', $tenant), ['email' => $user->email])->assertForbidden();
        $this->delete(route('landlord.tenants.invitation.destroy', $tenant))->assertForbidden();

        $this->actingAs($this->landlord)->delete(route('landlord.tenants.invitation.destroy', $tenant))->assertSessionHas('success');
        $this->actingAs($user)->post(route('tenant.invitations.accept', $tenant))->assertForbidden();
    }

    public function test_accounts_that_cannot_be_linked_are_refused(): void
    {
        $tenant = $this->tenant($this->property, $this->unit);
        $busy = $this->tenantUser();
        $other = $this->property($this->landlord());
        $this->tenant($other, $this->unit($other), $busy);
        $inactive = $this->tenantUser();
        $inactive->update(['is_active' => false]);

        foreach ([$busy->email, $inactive->email, $this->landlord->email, 'nobody@example.com'] as $email) {
            $this->actingAs($this->landlord)
                ->post(route('landlord.tenants.invitation.store', $tenant), ['email' => $email])
                ->assertSessionHasErrorsIn('invitation', 'email');
        }

        $this->assertNull($tenant->fresh()->invited_user_id);
    }

    public function test_a_tenant_with_an_active_tenancy_cannot_accept_a_second(): void
    {
        $user = $this->tenantUser();
        $tenant = $this->invited($user);
        $other = $this->property($this->landlord());
        $this->tenant($other, $this->unit($other), $user);

        $this->actingAs($user)->post(route('tenant.invitations.accept', $tenant))->assertSessionHasErrors('email');
        $this->assertNull($tenant->fresh()->user_id);
    }

    public function test_a_returning_tenant_sees_their_current_unit(): void
    {
        $user = $this->tenantUser();
        $old = $this->property($this->landlord());
        $old->update(['name' => 'Old Place']);
        $this->tenant($old, $this->unit($old), $user)->update(['is_active' => false]);
        $tenant = $this->invited($user);

        $this->actingAs($user)->get(route('tenant.dashboard'))->assertOk()->assertSee('Is this your home?');
        $this->post(route('tenant.invitations.accept', $tenant));

        $this->assertSame($tenant->id, $user->fresh()->tenantProfile->id);
        $this->get(route('tenant.dashboard'))->assertOk()->assertSee($this->property->name)->assertDontSee('Old Place');
    }

    public function test_ending_the_tenancy_withdraws_the_invitation(): void
    {
        $tenant = $this->invited($this->tenantUser());

        $this->actingAs($this->landlord)->patch(route('landlord.tenants.deactivate', $tenant));

        $this->assertNull($tenant->fresh()->invited_user_id);
    }
}
