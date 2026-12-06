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
        Schema::create('journals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entity_id')->constrained('entities')->cascadeOnDelete();
            $table->foreignId('period_id')->constrained('periods')->restrictOnDelete();
            $table->foreignId('transaction_id')->nullable()->constrained('transactions')->restrictOnDelete();
            $table->string('journal_number', 50);
            $table->date('journal_date');
            $table->enum('type', ['auto', 'manual', 'adjustment', 'closing', 'reversing'])->default('auto');
            $table->text('description')->nullable();
            $table->boolean('is_reversed')->default(false);
            $table->foreignId('reversed_journal_id')->nullable()->constrained('journals')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['entity_id', 'journal_number']);
            $table->index(['entity_id', 'journal_date']);
            $table->index(['entity_id', 'type']);
            $table->index(['entity_id', 'is_reversed']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('journals');
    }
};
