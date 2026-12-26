<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('expense_categories')->restrictOnDelete();
            $table->string('pocket', 16); // ukt | living
            $table->decimal('amount', 15, 2);
            $table->date('tx_date');
            $table->unsignedSmallInteger('report_year');
            $table->unsignedTinyInteger('report_month');
            $table->string('payment_method', 16);
            $table->string('merchant')->nullable();
            $table->string('description');
            $table->string('receipt_status', 16)->default('pending'); // attached | pending | self_declared
            $table->timestamps();

            $table->index(['profile_id', 'report_year', 'report_month']);
            $table->index(['profile_id', 'tx_date', 'amount']);
            $table->index(['profile_id', 'pocket']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
