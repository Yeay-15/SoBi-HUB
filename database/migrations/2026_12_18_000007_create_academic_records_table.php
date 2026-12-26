<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('semester_no');
            $table->string('academic_year', 9); // contoh: 2025/2026
            $table->string('status', 16)->default('aktif'); // aktif | cuti | lulus
            $table->unsignedSmallInteger('sks')->nullable();
            $table->decimal('ips', 3, 2)->nullable();
            $table->decimal('ipk', 3, 2)->nullable();
            $table->boolean('is_transition_month')->default(false);
            $table->timestamps();

            $table->unique(['profile_id', 'semester_no']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academic_records');
    }
};
