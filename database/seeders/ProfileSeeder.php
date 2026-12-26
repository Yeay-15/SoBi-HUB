<?php

namespace Database\Seeders;

use App\Models\Profile;
use App\Models\User;
use Illuminate\Database\Seeder;

class ProfileSeeder extends Seeder
{
    public function run(): void
    {
        // Ganti kredensial lewat .env (SOBIHUB_EMAIL / SOBIHUB_PASSWORD) sebelum dipakai di produksi.
        $user = User::firstOrCreate(
            ['email' => env('SOBIHUB_EMAIL', 'gilang@sobihub.test')],
            ['name' => 'Gilang Akbar Hadikosyah', 'password' => env('SOBIHUB_PASSWORD', 'password')]
        );

        Profile::updateOrCreate(['user_id' => $user->id], [
            'name' => 'Gilang Akbar Hadikosyah',
            'nim' => '240170133',
            'program_study' => 'S1 Teknik Informatika',
            'university' => 'Universitas Malikussaleh',
            'cohort_year' => 2024,
            'batch_name' => 'PFS 13',
            'academic_status' => 'aktif',
            'gpa_threshold' => 3.00,
            'report_due_day' => 5,
        ]);
    }
}
