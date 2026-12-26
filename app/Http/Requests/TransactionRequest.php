<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use App\Enums\Pocket;
use App\Models\ExpenseCategory;
use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class TransactionRequest extends FormRequest
{
    /** Batas total transaksi dalam sen (decimal 15,2 → 9.999.999.999.999,99). */
    private const MAX_CENTS = 999999999999999;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * Rincian belanja bersifat opsional. Baris yang sepenuhnya kosong dibuang; bila ada rincian,
     * nominal dari form diabaikan karena nominal transaksi = jumlah semua baris (dihitung di payload()).
     */
    protected function prepareForValidation(): void
    {
        $text = fn (mixed $v) => is_scalar($v) ? trim((string) $v) : '';
        $rows = [];

        foreach ((array) $this->input('items', []) as $row) {
            if (! is_array($row)) {
                continue;
            }

            $item = [
                'name' => $text($row['name'] ?? null),
                'quantity' => $text($row['quantity'] ?? null),
                'unit' => $text($row['unit'] ?? null) ?: null,
                'unit_price' => $text($row['unit_price'] ?? null),
                'category_id' => $text($row['category_id'] ?? null) ?: null,
            ];

            if ($item['name'] === '' && $item['quantity'] === '' && $item['unit_price'] === '') {
                continue;
            }

            $rows[] = $item;
        }

        $merge = ['items' => $rows];

        if ($rows !== []) {
            $merge['amount'] = null;
        }

        $this->merge($merge);
    }

    public function rules(): array
    {
        return [
            'tx_date' => ['required', 'date'],
            'amount' => [Rule::requiredIf(! $this->hasItems()), 'nullable', 'numeric', 'min:0.01', 'max:9999999999999.99'],
            'pocket' => ['required', Rule::enum(Pocket::class)->only([Pocket::Living, Pocket::Ukt])],
            'category_id' => ['required', Rule::exists('expense_categories', 'id')->where('is_active', true)],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'merchant' => ['nullable', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:255'],
            'receipt_status' => ['nullable', Rule::in(['pending', 'self_declared'])],
            'report_year' => ['nullable', 'required_with:report_month', 'integer', 'between:2020,2100'],
            'report_month' => ['nullable', 'required_with:report_year', 'integer', 'between:1,12'],
            'receipts' => ['nullable', 'array', 'max:10'],
            'receipts.*' => ['file', 'mimetypes:application/pdf,image/jpeg,image/png,image/webp', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'items' => ['array', 'max:100'],
            'items.*.name' => ['required', 'string', 'max:150'],
            'items.*.quantity' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999'],
            'items.*.unit' => ['nullable', 'string', 'max:20'],
            'items.*.unit_price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:999999999'],
            'items.*.category_id' => ['nullable', Rule::exists('expense_categories', 'id')->where('is_active', true)],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->hasAny(['pocket', 'category_id'])) {
                    return;
                }

                $category = ExpenseCategory::find($this->input('category_id'));
                if ($category && $category->pocket->value !== $this->input('pocket')) {
                    $validator->errors()->add('category_id', 'Kategori tidak sesuai dengan pos dana yang dipilih.');
                }
            },
            function (Validator $validator) {
                if (! $this->hasItems() || $this->itemErrors($validator)) {
                    return;
                }

                // kategori per item harus satu pos dengan transaksi
                $ids = collect($this->input('items'))->pluck('category_id')->filter()->unique()->values();
                if ($ids->isNotEmpty() && ! $validator->errors()->has('pocket')) {
                    $pockets = ExpenseCategory::whereIn('id', $ids)->get()->mapWithKeys(fn ($c) => [$c->id => $c->pocket->value]);

                    foreach ($this->input('items') as $i => $row) {
                        $cid = $row['category_id'] ?? null;
                        if ($cid !== null && ($pockets[(int) $cid] ?? null) !== $this->input('pocket')) {
                            $validator->errors()->add("items.$i.category_id", 'Kategori item tidak sesuai dengan pos dana yang dipilih.');
                        }
                    }
                }

                $total = array_sum(array_map(
                    fn ($r) => Money::lineTotal($r['quantity'], $r['unit_price']), $this->input('items')
                ));

                if ($total <= 0) {
                    $validator->errors()->add('items', 'Total rincian belanja harus lebih dari nol.');
                } elseif ($total > self::MAX_CENTS) {
                    $validator->errors()->add('items', 'Total rincian belanja terlalu besar.');
                }
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'tx_date' => 'tanggal transaksi', 'amount' => 'nominal', 'pocket' => 'pos dana',
            'category_id' => 'kategori', 'payment_method' => 'metode bayar', 'description' => 'deskripsi',
            'receipts.*' => 'bukti',
            'items' => 'rincian belanja', 'items.*.name' => 'nama item', 'items.*.quantity' => 'jumlah item', 'items.*.unit' => 'satuan',
            'items.*.unit_price' => 'harga satuan', 'items.*.category_id' => 'kategori item',
        ];
    }

    public function hasItems(): bool
    {
        return $this->input('items', []) !== [];
    }

    /** Data untuk model (tanpa file). `items` selalu ada (array kosong = tanpa rincian); `amount` = jumlah rincian bila ada. */
    public function payload(): array
    {
        $data = $this->safe()->except(['receipts', 'items']);
        $items = [];
        $total = 0;

        foreach (array_values($this->validated()['items'] ?? []) as $i => $row) {
            $line = Money::lineTotal($row['quantity'], $row['unit_price']);
            $total += $line;
            $items[] = [
                'name' => $row['name'],
                'quantity' => Money::fromCents(Money::toCents($row['quantity'])),
                'unit' => ($row['unit'] ?? null) ?: null,
                'unit_price' => Money::fromCents(Money::toCents($row['unit_price'])),
                'line_total' => Money::fromCents($line),
                'category_id' => ($row['category_id'] ?? null) !== null ? (int) $row['category_id'] : null,
                'sort_order' => $i,
            ];
        }

        if ($items !== []) {
            $data['amount'] = Money::fromCents($total);
        }

        $data['items'] = $items;

        return $data;
    }

    private function itemErrors(Validator $validator): bool
    {
        return collect($validator->errors()->keys())->contains(fn ($k) => $k === 'items' || str_starts_with($k, 'items.'));
    }
}
