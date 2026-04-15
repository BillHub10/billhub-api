<?php

namespace App\Observers;

use App\Models\BankTransaction;
use App\Models\Payment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class BankTransactionObserver
{
    /**
     * Handle the BankTransaction "creating" event.
     *
     * @param BankTransaction $transaction
     * @return void
     */
    public function creating(BankTransaction $transaction): void
    {
        if (! empty($transaction->date) && empty($transaction->transaction_created_at)) {
            $time = ! empty($transaction->time)
                ? $transaction->time
                : '00:00:00';

            $transaction->transaction_created_at = Carbon::parse(
                $transaction->date->format('Y-m-d') . ' ' . $time
            );
        }
    }

    /**
     * Handle the BankTransaction "created" event.
     *
     * @param BankTransaction $transaction
     * @return void
     */
    public function created(BankTransaction $transaction): void
    {
        $newTimestamp = Carbon::parse($transaction->transaction_created_at ?? $transaction->created_at);

        $latest = BankTransaction::where('bank_id', $transaction->bank_id)
            ->where('account_number', $transaction->account_number)
            ->where('id', '!=', $transaction->id)
            ->orderByDesc('transaction_created_at')
            ->first();

        if (! $latest) {
            $this->updateBankAccountBalance($transaction);
            $this->approvePaymentByTrackingKey($transaction);
            return;
        }

        $latestTimestamp = Carbon::parse($latest->transaction_created_at ?? $latest->created_at);

        if ($newTimestamp->greaterThan($latestTimestamp)) {
            $this->updateBankAccountBalance($transaction);
        }

        $this->approvePaymentByTrackingKey($transaction);
    }

    /**
     * Handle the BankTransaction "updated" event.
     *
     * @param BankTransaction $transaction
     * @return void
     */
    public function updated(BankTransaction $transaction): void
    {
        if ($transaction->wasChanged('tracking_key')) {
            $this->approvePaymentByTrackingKey($transaction);
        }
    }

    /**
     * Update the bank account balance with the transaction’s balance.
     *
     * @param BankTransaction $transaction
     * @return void
     */
    protected function updateBankAccountBalance(BankTransaction $transaction): void
    {
        if (! $transaction->account_number) {
            return;
        }

        DB::table('bank_accounts')
            ->where('account_number', $transaction->account_number)
            ->update([
                'balance' => $transaction->balance,
            ]);
    }

    /**
     * Approve payment linked by tracking key or reference.
     *
     * Priority:
     * 1) tracking_key
     * 2) reference + bank_id
     *
     * @param BankTransaction $transaction
     * @return void
     */
    protected function approvePaymentByTrackingKey(BankTransaction $transaction): void
    {
        if (! empty($transaction->tracking_key)) {
            Payment::where('tracking_key', $transaction->tracking_key)
                ->where('status', '!=', 'approved')
                ->update([
                    'status' => 'approved',
                ]);

            return;
        }

        if (empty($transaction->reference)) {
            return;
        }

        Payment::where('reference', $transaction->reference)
            ->where('bank_id', $transaction->bank_id)
            ->where('status', '!=', 'approved')
            ->update([
                'status' => 'approved',
            ]);
    }
}
