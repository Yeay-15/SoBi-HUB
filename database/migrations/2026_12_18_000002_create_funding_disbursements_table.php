<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('funding_disbursements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('period_year');
            $table->string('pocket', 16); // ukt | living | program
            $table->decimal('amount', 15, 2);
            $table->date('received_at');
            $table->unsignedTinyInteger('coverage_months')->default(12);
            $table->string('destination_account')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['profile_id', 'pocket']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('funding_disbursements');
    }
};
