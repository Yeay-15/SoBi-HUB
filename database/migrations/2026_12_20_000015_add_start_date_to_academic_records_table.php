<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Tanggal mulai semester (opsional). Kosong ⇒ tanggal acuan bawaan: ganjil 1 Sep, genap 1 Feb. */
    public function up(): void
    {
        Schema::table('academic_records', function (Blueprint $table) {
            $table->date('start_date')->nullable()->after('academic_year');
        });
    }

    public function down(): void
    {
        Schema::table('academic_records', function (Blueprint $table) {
            $table->dropColumn('start_date');
        });
    }
};
