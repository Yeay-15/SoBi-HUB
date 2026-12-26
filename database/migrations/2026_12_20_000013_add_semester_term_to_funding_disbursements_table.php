<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Semester untuk pos UKT/SPP: "ganjil" | "genap". period_year = tahun awal tahun akademik (2026 => 2026/2027). */
    public function up(): void
    {
        Schema::table('funding_disbursements', function (Blueprint $table) {
            $table->string('semester_term', 8)->nullable()->after('coverage_start_month');
        });
    }

    public function down(): void
    {
        Schema::table('funding_disbursements', function (Blueprint $table) {
            $table->dropColumn('semester_term');
        });
    }
};
