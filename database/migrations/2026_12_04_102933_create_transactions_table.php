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
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entity_id')->constrained('entities')->cascadeOnDelete();
            $table->foreignId('period_id')->constrained('periods')->restrictOnDelete();
            $table->date('transaction_date');
            $table->string('reference_number', 50);
            $table->enum('type', ['receipt', 'payment', 'transfer']);
            $table->foreignId('fund_id')->constrained('funds')->restrictOnDelete();
            $table->foreignId('party_id')->nullable()->constrained('parties')->nullOnDelete();
            $table->foreignId('source_account_id')->nullable()->constrained('chart_of_accounts')->restrictOnDelete();
            $table->foreignId('destination_account_id')->nullable()->constrained('chart_of_accounts')->restrictOnDelete();
            $table->foreignId('expense_account_id')->nullable()->constrained('chart_of_accounts')->restrictOnDelete();
            $table->enum('function_tag', ['program', 'admin_general', 'fundraising', 'none'])->default('none');
            $table->bigInteger('amount');
            $table->text('description')->nullable();
            $table->string('attachment_path')->nullable();
            $table->enum('status', ['draft', 'approved', 'reversed'])->default('draft');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['entity_id', 'reference_number']);
            $table->index(['entity_id', 'transaction_date']);
            $table->index(['entity_id', 'status']);
            $table->index(['entity_id', 'fund_id']);
            $table->index(['entity_id', 'created_by']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
