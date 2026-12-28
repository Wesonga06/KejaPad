<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\MaintenanceRequest;
use App\Models\MoveOutRequest;
use App\Models\Property;
use App\Models\RentRecord;
use App\Models\SecurityDeposit;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\UnitDocument;
use App\Models\UnitInspection;
use App\Models\User;
use App\Services\MoveOutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\CreatesMoveOutScenario;
use Tests\TestCase;

class FormerTenantAccessTest extends TestCase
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
        $this->owner = $this->makeLandlord();
        $this->user = $this->makeTenantUser();
        $this->property = $this->makeProperty($this->owner);
        $this->unit = $this->makeUnit($this->property);
        $this->tenant = $this->makeTenant($this->property, $this->unit, $this->user);
    }

    private function endTenancy(?string $acknowledged = null): void
    {
        $this->actingAs($this->owner)->patch(route('landlord.tenants.deactivate', $this->tenant), ['acknowledged' => $acknowledged])->assertSessionHasNoErrors()->assertRedirect();
        auth()->logout();
    }

    private function inspection(?Tenant $tenant, string $notes): UnitInspection
    {
        return UnitInspection::create([
            'unit_id' => $this->unit->id,
            'property_id' => $this->property->id,
            'tenant_id' => $tenant?->id,
            'type' => UnitInspection::TYPE_MOVE_IN,
            'status' => UnitInspection::STATUS_SUBMITTED,
            'inspection_date' => now()->toDateString(),
            'inspected_by' => $this->owner->id,
            'created_by' => $this->owner->id,
            'general_notes' => $notes,
        ]);
    }

    private function document(string $title, $uploadedAt): UnitDocument
    {
        $document = UnitDocument::create([
            'unit_id' => $this->unit->id,
            'property_id' => $this->property->id,
            'uploaded_by' => $this->owner->id,
            'title' => $title,
            'type' => 'other',
            'disk' => 'local',
            'path' => 'documents/missing.pdf',
            'visibility' => UnitDocument::VISIBILITY_TENANT,
        ]);
        $document->forceFill(['created_at' => $uploadedAt])->save();

        return $document;
    }

    public function test_former_tenant_can_sign_in_and_view_their_own_records(): void
    {
        RentRecord::create([
            'tenant_id' => $this->tenant->id,
            'property_id' => $this->property->id,
            'unit_id' => $this->unit->id,
            'month' => now()->month,
            'year' => now()->year,
            'amount_due' => 10000,
            'amount_paid' => 4000,
            'due_date' => now()->startOfMonth()->toDateString(),
            'status' => 'partial',
        ]);
        $this->makeDeposit($this->tenant, $this->property, $this->unit, 10000, 10000);
        $this->endTenancy('6000.00/0.00/10000.00');

        $this->post('/login', ['email' => $this->user->email, 'password' => 'password']);
        $this->assertAuthenticatedAs($this->user);

        $this->get(route('tenant.dashboard'))->assertOk()
            ->assertSee('Your tenancy has ended')
            ->assertSee('6,000.00')
            ->assertSee('Tenancy Records')
            ->assertDontSee(route('tenant.announcements.index'))
            ->assertDontSee(route('tenant.maintenance.create'));

        foreach (['payments', 'deposit.show', 'passport.show', 'move-out.index', 'maintenance.index', 'profile'] as $page) {
            $this->get(route('tenant.'.$page))->assertOk()
                ->assertDontSee(route('tenant.maintenance.create'))
                ->assertDontSee(route('tenant.move-out.create'));
        }
    }

    public function test_clearance_keeps_the_login_and_the_notice_viewable(): void
    {
        $service = app(MoveOutService::class);
        $moveOut = $service->createRequest($this->tenant, [
            'proposed_move_out_date' => now()->addMonthsNoOverflow(1)->toDateString(),
        ], $this->user);
        $service->transition($moveOut, MoveOutRequest::STATUS_APPROVED, $this->owner);
        $service->clear($moveOut->fresh(), $this->owner, [
            'clearance_decision' => 'cleared',
            'actual_move_out_date' => now()->addMonthsNoOverflow(1)->toDateString(),
        ]);

        $this->assertFalse($this->tenant->fresh()->is_active);
        $this->assertSame(now()->toDateString(), $this->tenant->fresh()->move_out_date->toDateString());

        $this->actingAs($this->user->fresh())->get(route('tenant.dashboard'))->assertOk()->assertSee('Your tenancy has ended');
        $this->get(route('tenant.move-out.show', $moveOut))->assertOk();
    }

    public function test_former_tenant_cannot_open_requests_notices_or_announcements(): void
    {
        Announcement::create([
            'user_id' => $this->owner->id,
            'property_id' => $this->property->id,
            'title' => 'Gate code',
            'body' => 'New gate code',
            'audience' => 'tenants',
            'is_published' => true,
        ]);
        $this->endTenancy();
        $this->actingAs($this->user);

        foreach (['announcements.index', 'maintenance.create', 'move-out.create'] as $page) {
            $this->get(route('tenant.'.$page))->assertRedirect(route('tenant.dashboard'));
        }

        $this->post(route('tenant.maintenance.store'), ['title' => 'Leak', 'description' => 'Leak', 'category' => 'plumbing', 'priority' => 'high'])
            ->assertRedirect(route('tenant.dashboard'));
        $this->post(route('tenant.move-out.store'), ['proposed_move_out_date' => now()->addMonths(2)->toDateString()])
            ->assertRedirect(route('tenant.dashboard'));

        $this->assertSame(0, MaintenanceRequest::count());
        $this->assertSame(0, MoveOutRequest::count());
        $this->assertFalse($this->user->can('create', MaintenanceRequest::class));
        $this->assertFalse($this->user->can('create', MoveOutRequest::class));
    }

    public function test_former_tenant_cannot_cancel_an_old_notice(): void
    {
        $moveOut = app(MoveOutService::class)->createRequest($this->tenant, [
            'proposed_move_out_date' => now()->addMonthsNoOverflow(1)->toDateString(),
        ], $this->user);
        $this->tenant->update(['is_active' => false, 'move_out_date' => now()->toDateString()]);

        $this->actingAs($this->user);
        foreach ([route('tenant.move-out.index'), route('tenant.move-out.show', $moveOut)] as $url) {
            $this->get($url)->assertOk()->assertDontSee(route('tenant.move-out.cancel', $moveOut));
        }
        $this->patch(route('tenant.move-out.cancel', $moveOut))->assertForbidden();
    }

    public function test_former_tenant_never_sees_the_next_tenancy(): void
    {
        $ownInspection = $this->inspection($this->tenant, 'Own inspection notes');
        $ownDocument = $this->document('Own lease', now()->subMonth());
        $this->endTenancy();

        $next = $this->makeTenant($this->property, $this->unit, $this->makeTenantUser(), 'Next Person');
        $nextInspection = $this->inspection($next, 'Next inspection notes');
        $sharedInspection = $this->inspection(null, 'Later unit notes');
        $nextDocument = $this->document('Next lease', now()->addDay());

        $this->actingAs($this->user);

        foreach (['overview', 'history', 'inspections', 'maintenance'] as $tab) {
            $this->get(route('tenant.passport.show', ['tab' => $tab]))->assertOk()
                ->assertSee('Own inspection notes')
                ->assertDontSee('Next Person')
                ->assertDontSee('Next inspection notes')
                ->assertDontSee('Later unit notes');
        }

        $this->get(route('tenant.passport.show', ['tab' => 'documents']))->assertOk()
            ->assertSee('Own lease')
            ->assertDontSee('Next lease');

        $this->assertTrue($this->user->can('view', $ownInspection));
        $this->assertTrue($this->user->can('view', $ownDocument));
        $this->assertFalse($this->user->can('view', $nextInspection));
        $this->assertFalse($this->user->can('view', $sharedInspection));
        $this->assertFalse($this->user->can('acknowledge', $nextInspection));
        $this->assertFalse($this->user->can('view', $nextDocument));
        $this->get(route('passport.documents.download', $nextDocument))->assertForbidden();
    }

    public function test_current_tenant_cannot_open_another_tenants_inspection(): void
    {
        $this->endTenancy();
        $next = $this->makeTenant($this->property, $this->unit, $this->makeTenantUser(), 'Next Person');
        $earlier = $this->inspection($this->tenant, 'Earlier notes');

        $this->assertFalse($next->user->can('view', $earlier));
        $this->assertFalse($next->user->can('acknowledge', $earlier));
        $this->assertTrue($next->user->can('view', $this->inspection(null, 'Unit notes')));
    }

    public function test_viewing_the_deposit_page_does_not_create_one_for_an_ended_tenancy(): void
    {
        $this->endTenancy();

        $this->actingAs($this->user)->get(route('tenant.deposit.show'))->assertRedirect(route('tenant.dashboard'));
        $this->assertSame(0, SecurityDeposit::count());
    }

    public function test_former_tenant_can_be_invited_and_accept_without_an_administrator(): void
    {
        $this->endTenancy();
        $newOwner = $this->makeLandlord();
        $newProperty = $this->makeProperty($newOwner);
        $newUnit = $this->makeUnit($newProperty, 12000, 'vacant');

        $this->actingAs($newOwner)->post(route('landlord.tenants.store'), [
            'full_name' => 'Jane Doe',
            'phone' => '0712345678',
            'email' => $this->user->email,
            'property_id' => $newProperty->id,
            'unit_id' => $newUnit->id,
            'move_in_date' => now()->toDateString(),
            'create_account' => 1,
        ])->assertSessionHasNoErrors();

        $tenancy = Tenant::where('unit_id', $newUnit->id)->sole();
        $this->assertSame($this->user->id, $tenancy->invited_user_id);

        $this->actingAs($this->user)->get(route('tenant.dashboard'))->assertOk()
            ->assertSee('Your tenancy has ended')
            ->assertSee(route('tenant.invitations.accept', $tenancy));
        $this->post(route('tenant.invitations.accept', $tenancy))->assertRedirect();

        $this->assertSame($this->user->id, $tenancy->fresh()->user_id);
        $this->get(route('tenant.dashboard'))->assertOk()->assertDontSee('Your tenancy has ended');
        $this->get(route('tenant.maintenance.create'))->assertOk();
    }

    public function test_an_account_deactivated_by_an_administrator_stays_blocked(): void
    {
        $this->user->update(['is_active' => false]);

        $this->actingAs($this->user)->get(route('tenant.dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
