<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Tanggal selesai semester (opsional); dipakai untuk indikator "semester berjalan" di dashboard. */
    public function up(): void
    {
        Schema::table('academic_records', function (Blueprint $table) {
            $table->date('end_date')->nullable()->after('start_date');
        });
    }

    public function down(): void
    {
        Schema::table('academic_records', function (Blueprint $table) {
            $table->dropColumn('end_date');
        });
    }
};
