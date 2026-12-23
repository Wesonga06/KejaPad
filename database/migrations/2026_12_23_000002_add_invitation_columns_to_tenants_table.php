<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->foreignId('invited_user_id')->nullable()->after('user_id')->constrained('users')->nullOnDelete();
            $table->timestamp('invitation_declined_at')->nullable()->after('invited_user_id');
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropConstrainedForeignId('invited_user_id');
            $table->dropColumn('invitation_declined_at');
        });
    }
};
