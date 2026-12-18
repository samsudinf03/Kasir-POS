<?php

namespace App\Livewire\Transactions;

use App\Enums\PaymentMethod;
use App\Enums\TransactionStatus;
use App\Models\Transaction;
use App\Models\User;
use App\Services\TransactionService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
#[Title('Riwayat Transaksi')]
class TransactionHistory extends Component
{
    use AuthorizesRequests;
    use WithPagination;

    public string $search = '';

    public string $dateFrom = '';

    public string $dateTo = '';

    public string $cashierId = '';

    public string $paymentMethod = '';

    public string $status = '';

    public bool $showDetailModal = false;

    public bool $showCancelModal = false;

    public ?Transaction $selectedTransaction = null;

    public ?int $cancellingId = null;

    public string $cancellationReason = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedDateFrom(): void
    {
        $this->resetPage();
    }

    public function updatedDateTo(): void
    {
        $this->resetPage();
    }

    public function updatedCashierId(): void
    {
        $this->resetPage();
    }

    public function updatedPaymentMethod(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function showDetail(int $id): void
    {
        $transaction = Transaction::query()->with(['details', 'user', 'cancelledBy'])->findOrFail($id);
        $this->authorize('view', $transaction);

        $this->selectedTransaction = $transaction;
        $this->showDetailModal = true;
    }

    public function openCancelModal(int $id): void
    {
        $transaction = Transaction::query()->findOrFail($id);
        $this->authorize('cancel', $transaction);

        $this->resetValidation();
        $this->cancellingId = $transaction->id;
        $this->cancellationReason = '';
        $this->showCancelModal = true;
    }

    public function cancelTransaction(TransactionService $transactionService): void
    {
        if (! $this->cancellingId) {
            return;
        }

        $transaction = Transaction::query()->findOrFail($this->cancellingId);
        $this->authorize('cancel', $transaction);

        $this->validate([
            'cancellationReason' => ['required', 'string', 'min:5', 'max:300'],
        ], [
            'cancellationReason.required' => 'Alasan pembatalan wajib diisi.',
            'cancellationReason.min' => 'Alasan pembatalan minimal 5 karakter.',
        ]);

        try {
            $transactionService->cancelTransaction(
                $transaction->id,
                (int) auth()->id(),
                $this->cancellationReason
            );

            $this->showCancelModal = false;
            $this->showDetailModal = false;
            $this->cancellingId = null;
            $this->dispatch('notify', message: 'Transaksi dibatalkan dan stok dikembalikan.', type: 'success');
        } catch (InvalidArgumentException $e) {
            $this->addError('cancellationReason', $e->getMessage());
        }
    }

    public function render()
    {
        $user = auth()->user();

        $transactions = Transaction::query()
            ->with(['user', 'details'])
            ->when(! $user->isAdmin(), fn ($q) => $q->where('user_id', $user->id))
            ->when($this->search !== '', function ($q) {
                $q->where('invoice_number', 'like', '%'.trim($this->search).'%');
            })
            ->when($this->dateFrom !== '', fn ($q) => $q->whereDate('transaction_date', '>=', $this->dateFrom))
            ->when($this->dateTo !== '', fn ($q) => $q->whereDate('transaction_date', '<=', $this->dateTo))
            ->when($user->isAdmin() && $this->cashierId !== '', fn ($q) => $q->where('user_id', $this->cashierId))
            ->when($this->paymentMethod !== '', fn ($q) => $q->where('payment_method', $this->paymentMethod))
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
            ->latest('transaction_date')
            ->paginate(15);

        return view('livewire.transactions.transaction-history', [
            'transactions' => $transactions,
            'cashiers' => $user->isAdmin() ? User::query()->orderBy('name')->get() : collect(),
            'paymentMethods' => PaymentMethod::cases(),
            'statuses' => TransactionStatus::cases(),
        ]);
    }
}
