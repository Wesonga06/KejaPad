<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unit_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('from_unit_id')->constrained('units')->cascadeOnDelete();
            $table->foreignId('to_unit_id')->constrained('units')->cascadeOnDelete();
            $table->date('moved_on');
            $table->decimal('old_rent', 10, 2);
            $table->decimal('new_rent', 10, 2);
            $table->json('starting_readings')->nullable();
            $table->foreignId('moved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('utility_charges', function (Blueprint $table) {
            $table->unique(['utility_id', 'tenant_id', 'unit_id', 'month', 'year'], 'utility_charges_period_unique');
        });

        Schema::table('utility_charges', function (Blueprint $table) {
            $table->dropUnique(['utility_id', 'tenant_id', 'month', 'year']);
        });
    }

    public function down(): void
    {
        Schema::table('utility_charges', function (Blueprint $table) {
            $table->unique(['utility_id', 'tenant_id', 'month', 'year']);
        });

        Schema::table('utility_charges', function (Blueprint $table) {
            $table->dropUnique('utility_charges_period_unique');
        });

        Schema::dropIfExists('unit_transfers');
    }
};
