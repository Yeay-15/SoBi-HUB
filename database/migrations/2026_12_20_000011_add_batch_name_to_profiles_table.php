<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Nama angkatan beasiswa (mis. "PFS 13"), terpisah dari tahun angkatan (cohort_year = 2026). */
    public function up(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            $table->string('batch_name', 50)->nullable()->after('cohort_year');
        });
    }

    public function down(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            $table->dropColumn('batch_name');
        });
    }
};
