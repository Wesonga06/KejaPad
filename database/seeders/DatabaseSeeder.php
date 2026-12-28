<?php

namespace Database\Seeders;

use App\Models\PaymentAccount;
use App\Models\Property;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Models\Utility;
use App\Services\DepositService;
use App\Services\RentGenerationService;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(DepositService $deposits, RentGenerationService $rent): void
    {
        if (app()->isProduction()) {
            $this->command?->error('Demo accounts use a public password, so they are not created in production.');

            return;
        }

        DB::transaction(function () use ($deposits, $rent) {
            $this->account('Super Admin', 'admin@kejapad.test', 'super_admin');
            $landlord = $this->account('Jane Landlord', 'landlord@kejapad.test', 'landlord');
            $caretaker = $this->account('Mike Caretaker', 'caretaker@kejapad.test', 'caretaker');
            $tenantUser = $this->account('Alice Tenant', 'tenant@kejapad.test', 'tenant');

            if ($tenantUser->tenantProfile()->exists()) {
                return;
            }

            $property = Property::create([
                'user_id' => $landlord->id,
                'name' => 'Demo Heights',
                'location' => 'Nairobi',
                'total_units' => 2,
                'status' => 'active',
            ]);
            $property->caretakers()->attach($caretaker);

            $unit = Unit::create([
                'property_id' => $property->id,
                'unit_number' => 'A1',
                'rent_amount' => 15000,
                'status' => 'occupied',
            ]);
            Unit::create([
                'property_id' => $property->id,
                'unit_number' => 'A2',
                'rent_amount' => 18000,
                'status' => 'vacant',
            ]);

            $tenant = Tenant::create([
                'user_id' => $tenantUser->id,
                'property_id' => $property->id,
                'unit_id' => $unit->id,
                'full_name' => $tenantUser->name,
                'phone' => '0712345678',
                'email' => $tenantUser->email,
                'move_in_date' => now()->startOfMonth(),
                'is_active' => true,
            ]);

            $property->utilities()->create(['name' => 'Water', 'billing_type' => Utility::TYPE_METERED, 'rate' => 150, 'measure' => 'm³'])
                ->units()->attach($unit);
            $property->utilities()->create(['name' => 'Garbage', 'billing_type' => Utility::TYPE_FIXED, 'rate' => 300])
                ->units()->attach($unit);

            PaymentAccount::create([
                'user_id' => $landlord->id,
                'type' => PaymentAccount::TYPE_PAYBILL,
                'account_name' => 'Demo Heights',
                'number' => '000000',
                'account_reference' => 'Your unit number',
            ]);

            $deposits->ensureForTenant($tenant);
            $rent->generateForTenant($tenant, now()->month, now()->year);
        });
    }

    private function account(string $name, string $email, string $role): User
    {
        return User::where('email', $email)->first() ?? User::factory()->create([
            'name' => $name,
            'email' => $email,
            'role' => $role,
            'status' => User::STATUS_APPROVED,
            'is_active' => true,
            'password' => env('DEMO_PASSWORD') ?: 'password',
        ]);
    }
}
