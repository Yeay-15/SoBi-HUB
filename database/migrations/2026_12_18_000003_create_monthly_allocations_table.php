<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monthly_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('disbursement_id')->constrained('funding_disbursements')->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');
            $table->decimal('allocated_amount', 15, 2);
            $table->decimal('carry_over_amount', 15, 2)->default(0); // dicadangkan; carry-over dihitung dinamis di Fase 1
            $table->boolean('is_manual_override')->default(false);
            $table->timestamps();

            $table->unique(['disbursement_id', 'year', 'month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monthly_allocations');
    }
};
