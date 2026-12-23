<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Property;
use App\Models\RentRecord;
use App\Models\Tenant;
use App\Models\User;
use App\Services\RentAllocationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\CreatesRentScenario;
use Tests\TestCase;

class PropertyArchivingTest extends TestCase
{
    use CreatesRentScenario, RefreshDatabase;

    private function propertyWithHistory(User $landlord, bool $active = false): array
    {
        $property = $this->property($landlord);
        $unit = $this->unit($property, 10000);
        $user = $this->tenantUser();
        $tenant = $this->tenant($property, $unit, $user, 'Past Tenant');
        $this->rent($tenant, $property, $unit, now()->month, now()->year, 10000, now()->toDateString());
        app(RentAllocationService::class)->recordPayment($tenant, 10000, ['method' => 'cash']);
        $tenant->update(['is_active' => $active]);

        return [$property, $unit, $tenant, $user];
    }

    private function assertHistoryKept(): void
    {
        $this->assertSame(1, Tenant::count());
        $this->assertSame(1, RentRecord::count());
        $this->assertSame(1, Payment::count());
    }

    public function test_archiving_hides_the_property_and_keeps_its_history(): void
    {
        $landlord = $this->landlord();
        [$property, , $tenant, $user] = $this->propertyWithHistory($landlord);

        $this->actingAs($landlord)
            ->delete(route('landlord.properties.destroy', $property))
            ->assertSessionHas('success');

        $this->assertSoftDeleted($property);
        $this->assertHistoryKept();

        $this->get(route('landlord.properties.index', ['archived' => 1]))->assertOk()->assertSee($property->name)->assertSee('Restore');
        $this->get(route('landlord.properties.edit', $property))->assertNotFound();
        $this->get(route('landlord.tenants.show', $tenant))->assertOk()->assertSee('Past Tenant');
        $this->get(route('landlord.tenants.index'))->assertOk()->assertSee('Past Tenant');
        $this->get(route('landlord.reports.rent-collection'))->assertOk()->assertSee('Past Tenant');
        $this->get(route('landlord.dashboard'))->assertOk();
        $this->get(route('landlord.reports.export.pdf', 'rent-collection'))->assertOk();
        $this->get(route('landlord.reports.export.excel', 'rent-collection'))->assertOk();

        $this->actingAs($user)->get(route('tenant.payments'))->assertOk()->assertSee($property->name);
    }

    public function test_a_property_with_active_tenants_cannot_be_archived(): void
    {
        $landlord = $this->landlord();
        [$property] = $this->propertyWithHistory($landlord, true);

        $this->actingAs($landlord)
            ->delete(route('landlord.properties.destroy', $property))
            ->assertSessionHas('error');

        $this->assertNotSoftDeleted($property);
    }

    public function test_only_the_owner_can_archive_or_restore(): void
    {
        $owner = $this->landlord();
        [$property] = $this->propertyWithHistory($owner);
        $other = $this->landlord();

        $this->actingAs($other)->delete(route('landlord.properties.destroy', $property))->assertForbidden();

        $property->delete();
        $this->actingAs($other)->patch(route('landlord.properties.restore', $property))->assertForbidden();
        $this->assertSoftDeleted($property);

        $this->actingAs($owner)->patch(route('landlord.properties.restore', $property))->assertSessionHas('success');
        $this->assertNotSoftDeleted($property);
    }

    public function test_closing_a_landlord_account_keeps_records_and_blocks_sign_in(): void
    {
        $landlord = $this->landlord();
        [$property] = $this->propertyWithHistory($landlord);

        $this->actingAs($landlord)->delete(route('profile.destroy'), ['password' => 'password'])->assertRedirect('/');

        $this->assertGuest();
        $this->assertFalse((bool) $landlord->fresh()->is_active);
        $this->assertSoftDeleted($property);
        $this->assertHistoryKept();
        $this->actingAs($landlord->fresh())->get(route('landlord.dashboard'))->assertRedirect(route('login'));
    }

    public function test_a_landlord_with_active_tenants_cannot_close_their_account(): void
    {
        $landlord = $this->landlord();
        $this->propertyWithHistory($landlord, true);

        $this->actingAs($landlord)->delete(route('profile.destroy'), ['password' => 'password'])->assertSessionHas('error');

        $this->assertAuthenticatedAs($landlord);
        $this->assertTrue((bool) $landlord->fresh()->is_active);
        $this->assertSame(1, Property::count());
    }

    public function test_an_admin_cannot_delete_a_landlord_with_archived_properties(): void
    {
        $landlord = $this->landlord();
        [$property] = $this->propertyWithHistory($landlord);
        $property->delete();
        $admin = User::factory()->create(['role' => 'super_admin', 'is_active' => true]);

        $this->actingAs($admin)->delete(route('super_admin.users.destroy', $landlord))->assertSessionHas('error');

        $this->assertNotNull($landlord->fresh());
        $this->assertHistoryKept();
    }

    public function test_a_unit_with_tenant_records_cannot_be_deleted_but_an_unused_one_can(): void
    {
        $landlord = $this->landlord();
        [$property, $unit] = $this->propertyWithHistory($landlord);
        $unused = $property->units()->create(['unit_number' => 'Z9', 'rent_amount' => 5000, 'status' => 'vacant']);

        $this->actingAs($landlord)->delete(route('landlord.units.destroy', [$property, $unit]))->assertSessionHas('error');
        $this->actingAs($landlord)->delete(route('landlord.units.destroy', [$property, $unused]))->assertSessionHas('success');

        $this->assertNotNull($unit->fresh());
        $this->assertNull($unused->fresh());
        $this->assertHistoryKept();
    }
}
