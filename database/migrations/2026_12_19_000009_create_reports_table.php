<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->string('report_type', 16); // monthly | semester | annual
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month')->nullable();
            $table->unsignedTinyInteger('semester_no')->nullable(); // 1 = ganjil, 2 = genap
            $table->string('status', 16)->default('draft'); // draft | ready | submitted
            $table->json('narrative_json')->nullable();
            $table->json('snapshot_json')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->text('submission_notes')->nullable();
            $table->timestamps();

            $table->index(['profile_id', 'report_type', 'year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
