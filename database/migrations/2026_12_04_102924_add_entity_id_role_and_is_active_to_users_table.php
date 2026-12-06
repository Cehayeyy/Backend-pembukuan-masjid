<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('entity_id')->after('id')->constrained('entities')->cascadeOnDelete();
            $table->enum('role', ['bendahara', 'ketua', 'pengawas', 'pembaca'])->default('pembaca')->after('password');
            $table->boolean('is_active')->default(true)->after('role');

            $table->index(['entity_id', 'role']);
            $table->index(['entity_id', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['entity_id', 'role']);
            $table->dropIndex(['entity_id', 'is_active']);
            $table->dropConstrainedForeignId('entity_id');
            $table->dropColumn(['role', 'is_active']);
        });
    }
};
