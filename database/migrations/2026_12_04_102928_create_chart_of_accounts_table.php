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
        Schema::create('chart_of_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entity_id')->constrained('entities')->cascadeOnDelete();
            $table->string('code', 20);
            $table->string('name');
            $table->enum('group_type', ['asset', 'liability', 'net_asset', 'revenue', 'expense']);
            $table->enum('normal_balance', ['debit', 'credit']);
            $table->enum('restriction_class', ['unrestricted', 'restricted', 'follow_fund', 'none'])->default('none');
            $table->enum('cash_flow_category', ['operating', 'investing', 'financing', 'none'])->default('none');
            $table->boolean('is_system_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['entity_id', 'code']);
            $table->index(['entity_id', 'group_type']);
            $table->index(['entity_id', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('chart_of_accounts');
    }
};
