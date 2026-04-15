<?php

namespace App\Observers\Transaction;


use App\Models\Transaction;

class TransactionObserver
{
    /**
     * Handle the Transaction "created" event.
     *
     * @param Transaction $transaction
     * @return void
     */
    public function creating(Transaction $transaction): void
    {
        $transaction->reference = timestamp();
    }
}
