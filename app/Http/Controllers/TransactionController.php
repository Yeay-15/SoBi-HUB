<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Enums\Pocket;
use App\Enums\ReceiptStatus;
use App\Http\Controllers\Concerns\ResolvesProfile;
use App\Http\Requests\TransactionRequest;
use App\Models\ExpenseCategory;
use App\Models\Transaction;
use App\Services\TransactionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransactionController extends Controller
{
    use ResolvesProfile;

    public function __construct(private TransactionService $transactions) {}

    public function index(Request $request): View
    {
        $profile = $this->profile($request);

        $filters = $request->validate([
            'month' => ['nullable', 'integer', 'between:1,12'],
            'year' => ['nullable', 'integer', 'between:2020,2100'],
            'pocket' => ['nullable', 'in:ukt,living'],
            'category_id' => ['nullable', 'integer'],
            'receipt_status' => ['nullable', 'in:attached,pending,self_declared'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        return view('transactions.index', [
            'transactions' => $profile->transactions()->with(['category', 'items.category'])->withCount('attachments')
                ->filter($filters)->orderByDesc('tx_date')->orderByDesc('id')->paginate(15)->withQueryString(),
            'total' => $profile->transactions()->filter($filters)->sum('amount'),
            'categories' => ExpenseCategory::orderBy('sort_order')->get(),
            'filters' => $filters,
        ]);
    }

    public function create(): View
    {
        return view('transactions.create', $this->formData(null));
    }

    public function store(TransactionRequest $request): RedirectResponse
    {
        $tx = $this->transactions->create(
            $this->profile($request), $request->payload(), $request->file('receipts', [])
        );

        return $this->saved($tx, 'Pengeluaran tersimpan.');
    }

    public function edit(Request $request, Transaction $transaction): View
    {
        $this->authorizeOwner($request, $transaction);

        return view('transactions.edit', $this->formData($transaction->load('attachments')));
    }

    public function update(TransactionRequest $request, Transaction $transaction): RedirectResponse
    {
        $this->authorizeOwner($request, $transaction);

        $tx = $this->transactions->update($transaction, $request->payload(), $request->file('receipts', []));

        return $this->saved($tx, 'Pengeluaran diperbarui.');
    }

    public function destroy(Request $request, Transaction $transaction): RedirectResponse
    {
        $this->authorizeOwner($request, $transaction);
        $this->transactions->delete($transaction);

        return redirect()->route('transactions.index')->with('status', 'Pengeluaran dihapus.');
    }

    private function saved(Transaction $tx, string $message): RedirectResponse
    {
        $redirect = redirect()->route('transactions.index')->with('status', $message);

        if ($duplicate = $this->transactions->findDuplicate($tx)) {
            $redirect->with('warning', sprintf(
                'Potensi duplikat: ada transaksi lain pada tanggal & nominal yang sama ("%s").',
                $duplicate->description
            ))->with('warning_url', route('transactions.edit', $duplicate));
        }

        return $redirect;
    }

    private function formData(?Transaction $transaction): array
    {
        return [
            'transaction' => $transaction,
            'categories' => ExpenseCategory::where('is_active', true)->orderBy('sort_order')->get(),
            'pockets' => [Pocket::Living, Pocket::Ukt],
            'methods' => PaymentMethod::cases(),
            'statuses' => [ReceiptStatus::Pending, ReceiptStatus::SelfDeclared],
        ];
    }
}
