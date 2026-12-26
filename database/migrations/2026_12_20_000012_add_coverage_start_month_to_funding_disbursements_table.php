<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Bulan pertama cakupan envelope (1-12) pada tahun periode. Null = ikut bulan tanggal terima (perilaku lama). */
    public function up(): void
    {
        Schema::table('funding_disbursements', function (Blueprint $table) {
            $table->unsignedTinyInteger('coverage_start_month')->nullable()->after('coverage_months');
        });
    }

    public function down(): void
    {
        Schema::table('funding_disbursements', function (Blueprint $table) {
            $table->dropColumn('coverage_start_month');
        });
    }
};
