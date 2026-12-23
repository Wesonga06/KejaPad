<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('utilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->string('billing_type', 20);
            $table->decimal('rate', 10, 2);
            $table->string('measure', 20)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['property_id', 'name']);
        });

        Schema::create('unit_utility', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('utility_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['unit_id', 'utility_id']);
        });

        Schema::create('utility_charges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('utility_id')->constrained()->restrictOnDelete();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->unsignedTinyInteger('month');
            $table->unsignedSmallInteger('year');
            $table->decimal('previous_reading', 12, 3)->nullable();
            $table->decimal('current_reading', 12, 3)->nullable();
            $table->string('measure', 20)->nullable();
            $table->decimal('rate', 10, 2);
            $table->decimal('amount', 14, 2);
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['utility_id', 'tenant_id', 'month', 'year']);
            $table->index(['property_id', 'year', 'month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('utility_charges');
        Schema::dropIfExists('unit_utility');
        Schema::dropIfExists('utilities');
    }
};
