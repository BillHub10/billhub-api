<?php

namespace App\Observers\Transaction;

use App\Models\Transaction;
use Illuminate\Support\Facades\DB;

class BalanceObserver
{
    /**
     * Handle the Transaction "created" event.
     *
     * @param Transaction $transaction
     * @return void
     */
    public function created(Transaction $transaction): void
    {
        $fromAccount = $transaction->from;
        $toAccount = $transaction->to;

        if ($fromAccount) {
            $fromAccount->balance -= $transaction->amount;
            $transaction->from_balance = $fromAccount->balance;
        }

        if ($toAccount) {
            $toAccount->balance += $transaction->amount;
            $transaction->to_balance = $toAccount->balance;
        }

        DB::transaction(function () use ($fromAccount, $toAccount, $transaction) {
            $fromAccount?->save();
            $toAccount?->save();
            $transaction->save();
        });
    }
}
