<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('nim', 32)->nullable()->unique();
            $table->string('program_study');
            $table->string('faculty')->nullable();
            $table->string('university');
            $table->unsignedSmallInteger('cohort_year');
            $table->string('academic_status', 32)->default('aktif');
            $table->string('korwil_name')->nullable();
            $table->string('korwil_contact')->nullable();
            $table->decimal('gpa_threshold', 3, 2)->default(3.00);
            $table->unsignedTinyInteger('report_due_day')->default(5);
            $table->boolean('carry_over_enabled')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profiles');
    }
};
