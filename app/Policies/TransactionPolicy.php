<?php

namespace App\Policies;

use App\Models\Transaction;
use App\Models\User;

class TransactionPolicy
{
    /**
     * Admin dapat melihat semua transaksi; kasir hanya transaksi miliknya.
     */
    public function view(User $user, Transaction $transaction): bool
    {
        return $user->isAdmin() || $transaction->user_id === $user->id;
    }

    /**
     * Hanya admin yang dapat membatalkan transaksi yang sudah selesai.
     */
    public function cancel(User $user, Transaction $transaction): bool
    {
        return $user->isAdmin();
    }
}
