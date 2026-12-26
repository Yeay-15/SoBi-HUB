<?php

namespace Database\Seeders;

use App\Models\ExpenseCategory;
use Illuminate\Database\Seeder;

class ExpenseCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['Makan & Konsumsi', 'living'],
            ['Kos / Tempat Tinggal', 'living'],
            ['Kuota Internet & Telekomunikasi', 'living'],
            ['Buku & ATK', 'living'],
            ['Transportasi', 'living'],
            ['Penunjang Perkuliahan', 'living'],
            ['Kebutuhan Pribadi', 'living'],
            ['Pakaian', 'living'],
            ['Perlengkapan Kos', 'living'],
            ['UKT / SPP', 'ukt'],
            ['Lainnya', 'living'],
        ];

        foreach ($categories as $i => [$name, $pocket]) {
            ExpenseCategory::updateOrCreate(
                ['name' => $name],
                ['pocket' => $pocket, 'sort_order' => $i + 1, 'is_active' => true]
            );
        }
    }
}
