<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesProfile;
use App\Http\Requests\TransactionImportRequest;
use App\Models\ExpenseCategory;
use App\Models\Profile;
use App\Services\TransactionCsvImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

/**
 * Impor CSV pengeluaran, dua langkah: unggah → pratinjau (tidak menyimpan apa pun) → konfirmasi.
 * Baris valid hasil pratinjau disimpan sementara di cache, dikunci per profil + token acak,
 * sehingga token milik profil lain tidak bisa dipakai (hasilnya sama dengan token kedaluwarsa).
 */
class TransactionImportController extends Controller
{
    use ResolvesProfile;

    public function __construct(private TransactionCsvImportService $import) {}

    public function create(): View
    {
        return view('transactions.import', [
            'categories' => ExpenseCategory::where('is_active', true)->orderBy('sort_order')->get(),
            'maxRows' => (int) config('sobihub.import.max_rows'),
            'maxKb' => (int) config('sobihub.import.max_kb'),
        ]);
    }

    public function template(): Response
    {
        return response($this->import->template(), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template-impor-pengeluaran.csv"',
        ]);
    }

    public function preview(TransactionImportRequest $request): View|RedirectResponse
    {
        $profile = $this->profile($request);
        $file = $request->file('csv');
        $result = $this->import->parse($file->getRealPath(), $profile);

        if ($result['fatal'] !== null) {
            return redirect()->route('transactions.import')->withErrors(['csv' => $result['fatal']]);
        }

        $token = Str::random(40);
        $filename = Str::limit($file->getClientOriginalName(), 120, '');

        Cache::put($this->key($profile, $token), [
            'rows' => array_values(array_filter($result['rows'], fn ($r) => $r['data'] !== null)),
            'filename' => $filename,
        ], now()->addMinutes((int) config('sobihub.import.ttl_minutes', 30)));

        return view('transactions.import-preview', [
            'rows' => $result['rows'],
            'summary' => $result['summary'],
            'token' => $token,
            'filename' => $filename,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $profile = $this->profile($request);
        $input = $request->validate([
            'token' => ['required', 'string', 'size:40'],
        ]);

        // pull() = ambil sekaligus hapus: klik ganda "Impor" tidak menyimpan dua kali
        $payload = Cache::pull($this->key($profile, $input['token']));

        if (! is_array($payload)) {
            return redirect()->route('transactions.import')
                ->withErrors(['csv' => 'Pratinjau sudah kedaluwarsa atau sudah diimpor. Unggah ulang file CSV.']);
        }

        try {
            $result = $this->import->commit($profile, $payload['rows'], $request->boolean('include_duplicates'), $payload['filename']);
        } catch (Throwable $e) {
            Cache::put($this->key($profile, $input['token']), $payload, now()->addMinutes((int) config('sobihub.import.ttl_minutes', 30)));

            throw $e; // transaksi DB sudah di-rollback; pengguna bisa mencoba lagi dari pratinjau yang sama
        }

        $message = "{$result['created']} pengeluaran diimpor.";
        if ($result['skipped_duplicates'] > 0) {
            $message .= " {$result['skipped_duplicates']} baris duplikat dilewati.";
        }

        $redirect = redirect()->route('transactions.index')->with('status', $message);

        if ($result['created'] > 0) {
            $redirect->with('warning', 'Pengeluaran hasil impor berstatus "Menunggu Struk" (kecuali yang Anda tandai Nota Mandiri). Lengkapi struknya sebelum laporan ditandai Siap Submit.');
        }

        return $redirect;
    }

    private function key(Profile $profile, string $token): string
    {
        return "tx-import:{$profile->id}:{$token}";
    }
}
