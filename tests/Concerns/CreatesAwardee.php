<?php

namespace Tests\Concerns;

use App\Models\ExpenseCategory;
use App\Models\FundingDisbursement;
use App\Models\Profile;
use App\Models\Transaction;
use App\Models\User;
use App\Services\FundingAllocationService;

trait CreatesAwardee
{
    /** @return array{0: User, 1: Profile} */
    protected function awardee(array $profile = []): array
    {
        $user = User::factory()->create();
        $p = Profile::create(array_merge([
            'user_id' => $user->id,
            'name' => $user->name,
            'nim' => (string) random_int(100000000, 999999999),
            'program_study' => 'S1 Teknik Informatika',
            'university' => 'Universitas Malikussaleh',
            'cohort_year' => 2024,
            'gpa_threshold' => 3.00,
            'report_due_day' => 5,
        ], $profile));

        return [$user, $p];
    }

    protected function category(string $name = 'Makan & Konsumsi', string $pocket = 'living'): ExpenseCategory
    {
        return ExpenseCategory::firstOrCreate(['name' => $name], ['pocket' => $pocket, 'sort_order' => 1, 'is_active' => true]);
    }

    protected function disbursement(Profile $p, string $pocket, string $amount, string $receivedAt = '2026-12-01', int $months = 12): FundingDisbursement
    {
        $d = $p->disbursements()->create([
            'period_year' => 2026, 'pocket' => $pocket, 'amount' => $amount,
            'received_at' => $receivedAt, 'coverage_months' => $months,
        ]);
        app(FundingAllocationService::class)->sync($d);

        return $d;
    }

    protected function expense(Profile $p, string $pocket, string $amount, string $date = '2026-12-05', string $status = 'pending'): Transaction
    {
        $cat = $pocket === 'ukt' ? $this->category('UKT / SPP', 'ukt') : $this->category();
        $d = \Illuminate\Support\Carbon::parse($date);

        return $p->transactions()->create([
            'category_id' => $cat->id, 'pocket' => $pocket, 'amount' => $amount, 'tx_date' => $date,
            'report_year' => $d->year, 'report_month' => $d->month, 'payment_method' => 'qris',
            'description' => 'Uji '.$pocket, 'receipt_status' => $status,
        ]);
    }
}
