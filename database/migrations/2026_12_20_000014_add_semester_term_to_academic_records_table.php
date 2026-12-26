<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Jenis semester: "ganjil" | "genap". semester_no tetap ada untuk urutan, grafik, dan laporan. */
    public function up(): void
    {
        Schema::table('academic_records', function (Blueprint $table) {
            $table->string('semester_term', 8)->nullable()->after('semester_no');
        });

        DB::table('academic_records')->whereRaw('semester_no % 2 = 1')->update(['semester_term' => 'ganjil']);
        DB::table('academic_records')->whereRaw('semester_no % 2 = 0')->update(['semester_term' => 'genap']);
    }

    public function down(): void
    {
        Schema::table('academic_records', function (Blueprint $table) {
            $table->dropColumn('semester_term');
        });
    }
};
