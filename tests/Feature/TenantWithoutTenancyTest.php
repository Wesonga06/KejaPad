<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Concerns\CreatesRentScenario;
use Tests\TestCase;

class TenantWithoutTenancyTest extends TestCase
{
    use CreatesRentScenario, RefreshDatabase;

    public static function tenancyPages(): array
    {
        return array_map(fn ($route) => [$route], [
            'tenant.dashboard',
            'tenant.payments',
            'tenant.announcements.index',
            'tenant.maintenance.index',
            'tenant.maintenance.create',
            'tenant.move-out.index',
            'tenant.move-out.create',
            'tenant.deposit.show',
            'tenant.passport.show',
        ]);
    }

    #[DataProvider('tenancyPages')]
    public function test_unlinked_tenant_sees_an_explanation_instead_of_an_error(string $route): void
    {
        $this->actingAs($this->tenantUser())
            ->get(route($route))
            ->assertOk()
            ->assertSee('linked yet');
    }

    public function test_linked_tenant_still_reaches_tenancy_pages(): void
    {
        $property = $this->property($this->landlord());
        $user = $this->tenantUser();
        $this->tenant($property, $this->unit($property), $user);

        foreach (['tenant.payments', 'tenant.announcements.index', 'tenant.maintenance.index', 'tenant.move-out.index'] as $route) {
            $this->actingAs($user)->get(route($route))
                ->assertOk()
                ->assertDontSee('linked yet');
        }
    }

    public function test_unlinked_tenant_is_still_refused_another_tenants_records(): void
    {
        $property = $this->property($this->landlord());
        $unit = $this->unit($property);
        $tenant = $this->tenant($property, $unit, $this->tenantUser());
        $rent = $this->rent($tenant, $property, $unit, now()->month, now()->year, 10000, now()->toDateString());

        $this->actingAs($this->tenantUser())->get(route('tenant.pay', $rent))->assertForbidden();
    }

    public function test_unlinked_tenant_can_open_their_profile(): void
    {
        $this->actingAs($this->tenantUser())->get(route('tenant.profile'))->assertOk();
    }
}
