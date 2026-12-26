<?php

namespace App\Services;

use App\Enums\DocSlot;
use App\Enums\ReceiptStatus;
use App\Models\AuditLog;
use App\Models\Profile;
use App\Models\Transaction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

class TransactionService
{
    public function __construct(private AttachmentService $attachments) {}

    /** @param UploadedFile[] $files */
    public function create(Profile $profile, array $data, array $files = []): Transaction
    {
        return $this->attachments->inTransaction(function () use ($profile, $data, $files) {
            $tx = $profile->transactions()->create($this->normalize($data));
            $this->syncItems($tx, $data['items'] ?? []);
            $this->attachments->store($tx, $profile->id, $files, DocSlot::Receipt, 'receipts');
            $this->syncReceiptStatus($tx, $data['receipt_status'] ?? null);

            return $tx;
        });
    }

    /** @param UploadedFile[] $files */
    public function update(Transaction $tx, array $data, array $files = []): Transaction
    {
        return $this->attachments->inTransaction(function () use ($tx, $data, $files) {
            $tx->update($this->normalize($data));
            $txChanged = $tx->wasChanged();

            // `items` hanya disentuh bila disertakan: pemanggil lain (mis. impor CSV) tidak menghapus rincian.
            if (array_key_exists('items', $data)) {
                $before = $this->itemSignature($tx);
                $this->syncItems($tx, $data['items'] ?? []);

                if (! $txChanged && $before !== $this->itemSignature($tx)) {
                    // nominal/kolom lain tidak berubah sehingga trait Audited diam: catat perubahan rincian di sini
                    AuditLog::record('updated', $tx, $tx->auditLabel(), [
                        'rincian' => ['old' => $before['count'].' item', 'new' => count($data['items'] ?? []).' item'],
                    ]);
                }
            }

            $this->attachments->store($tx, $tx->profile_id, $files, DocSlot::Receipt, 'receipts');
            $this->syncReceiptStatus($tx, $data['receipt_status'] ?? null);

            return $tx;
        });
    }

    public function delete(Transaction $tx): void
    {
        $paths = $tx->attachments()->pluck('file_path')->all();

        \Illuminate\Support\Facades\DB::transaction(function () use ($tx) {
            $tx->attachments()->delete();
            $tx->items()->delete();
            $tx->delete();
        });

        Storage::disk(AttachmentService::DISK)->delete($paths);
    }

    /**
     * Aturan D-06: ada file => attached; semua file dihapus => pending
     * (kecuali pilihan eksplisit self_declared); self_declared tanpa file dipertahankan.
     */
    public function syncReceiptStatus(Transaction $tx, ?string $requested = null): void
    {
        $hasFiles = $tx->attachments()->exists();

        $status = match (true) {
            $hasFiles => ReceiptStatus::Attached,
            $requested === ReceiptStatus::SelfDeclared->value => ReceiptStatus::SelfDeclared,
            $requested === ReceiptStatus::Pending->value => ReceiptStatus::Pending,
            $tx->receipt_status === ReceiptStatus::Attached => ReceiptStatus::Pending,
            default => $tx->receipt_status ?? ReceiptStatus::Pending,
        };

        if ($tx->receipt_status !== $status) {
            $tx->update(['receipt_status' => $status]);
        }
    }

    /** Transaksi lain pada tanggal & nominal yang sama (potensi duplikat). */
    public function findDuplicate(Transaction $tx): ?Transaction
    {
        return Transaction::query()
            ->where('profile_id', $tx->profile_id)
            ->whereDate('tx_date', $tx->tx_date)
            ->where('amount', $tx->amount)
            ->whereKeyNot($tx->id)
            ->first();
    }

    /**
     * Ganti seluruh rincian transaksi dengan $items (array kosong = hapus rincian).
     * Invarian: bila ada rincian, transactions.amount == jumlah line_total (dijamin TransactionRequest::payload()).
     *
     * @param array<int, array<string, mixed>> $items
     */
    private function syncItems(Transaction $tx, array $items): void
    {
        $tx->items()->delete();

        foreach (array_values($items) as $i => $item) {
            $tx->items()->create([
                'name' => $item['name'],
                'quantity' => $item['quantity'],
                'unit' => $item['unit'] ?? null,
                'unit_price' => $item['unit_price'],
                'line_total' => $item['line_total'],
                'category_id' => $item['category_id'] ?? null,
                'sort_order' => $item['sort_order'] ?? $i,
            ]);
        }

        $tx->unsetRelation('items');
    }

    /** @return array{count: int, hash: string} */
    private function itemSignature(Transaction $tx): array
    {
        $rows = $tx->items()->get(['name', 'quantity', 'unit', 'unit_price', 'line_total', 'category_id'])->toArray();

        return ['count' => count($rows), 'hash' => md5(json_encode($rows))];
    }

    private function normalize(array $data): array
    {
        unset($data['receipts'], $data['receipt_status'], $data['items']);

        $date = Carbon::parse($data['tx_date']);
        $data['report_year'] = $data['report_year'] ?? $date->year;
        $data['report_month'] = $data['report_month'] ?? $date->month;

        return $data;
    }
}
