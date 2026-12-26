<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->string('type', 16); // org | achievement | ccb | aksi_sobi | deb_sobi | volunteer
            $table->string('title');
            $table->string('organizer')->nullable();
            $table->string('role', 16)->nullable();
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->string('location')->nullable();
            $table->string('progress_status', 16)->default('rencana');
            $table->text('summary')->nullable();
            $table->timestamps();

            $table->index(['profile_id', 'start_date']);
            $table->index(['profile_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activities');
    }
};
