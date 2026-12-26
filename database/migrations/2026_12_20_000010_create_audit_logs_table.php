<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->string('event', 16);                    // created | updated | deleted | backup
            $table->string('subject_type', 32)->nullable(); // kunci pendek (transaction, funding, ...), BUKAN FQCN
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('subject_label')->nullable();    // snapshot teks agar tetap terbaca setelah data dihapus
            $table->json('details')->nullable();            // updated: {kolom: {old, new}} · backup: ringkasan
            $table->timestamp('created_at')->useCurrent();

            $table->index(['profile_id', 'id']);
            $table->index(['profile_id', 'subject_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
