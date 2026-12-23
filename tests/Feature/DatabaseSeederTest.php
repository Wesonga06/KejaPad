<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_demo_account_can_sign_in(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach (['admin', 'landlord', 'caretaker', 'tenant'] as $name) {
            $this->post(route('login'), ['email' => $name.'@kejapad.test', 'password' => 'password'])
                ->assertSessionHasNoErrors();
            $this->assertAuthenticated();
            $this->post(route('logout'));
        }
    }

    public function test_the_demo_tenant_has_a_working_tenancy(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->actingAs(User::where('email', 'tenant@kejapad.test')->first())
            ->get(route('tenant.payments'))
            ->assertOk()
            ->assertSee('Demo Heights');

        foreach (['tenant.announcements.index', 'tenant.maintenance.index', 'tenant.move-out.index', 'tenant.deposit.show', 'tenant.passport.show'] as $route) {
            $this->get(route($route))->assertOk();
        }
    }

    public function test_seeding_twice_does_not_duplicate_or_overwrite(): void
    {
        $this->seed(DatabaseSeeder::class);
        User::where('email', 'landlord@kejapad.test')->update(['name' => 'Changed Name']);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(4, User::count());
        $this->assertSame(1, Property::count());
        $this->assertSame(1, Tenant::count());
        $this->assertDatabaseHas('users', ['email' => 'landlord@kejapad.test', 'name' => 'Changed Name']);
    }

    public function test_demo_accounts_are_not_created_in_production(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        (new DatabaseSeeder)->setContainer($this->app)->__invoke();

        $this->assertSame(0, User::count());
    }
}
