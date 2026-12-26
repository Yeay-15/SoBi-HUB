<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->morphs('attachable');
            $table->string('doc_slot', 32);
            $table->string('file_path'); // relatif terhadap disk "local" (storage/app/private)
            $table->string('original_name');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size_bytes');
            $table->string('caption')->nullable();
            $table->boolean('has_sobi_attribute')->default(false);
            $table->timestamps();

            $table->index(['profile_id', 'doc_slot']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attachments');
    }
};
