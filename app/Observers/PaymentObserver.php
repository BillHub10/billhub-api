<?php

namespace App\Observers;

use App\Models\Payment;
use App\Models\BankTransaction;

class PaymentObserver
{
    /**
     * Handle the Payment "created" event.
     */
    public function created(Payment $payment): void
    {
        $this->syncBankTransaction($payment);
    }

    /**
     * Handle the Payment "updated" event.
     */
    public function updated(Payment $payment): void
    {
        if ($payment->wasChanged('status') && $payment->status === 'approved') {
            $this->syncBankTransaction($payment);
        }
    }

    /**
     * Sync bank transaction by tracking key or reference.
     *
     * Priority:
     * 1) tracking_key
     * 2) reference + bank_id
     *
     * @param Payment $payment
     * @return void
     */
    protected function syncBankTransaction(Payment $payment): void
    {
        if ($payment->status !== 'approved') {
            return;
        }

        if (! empty($payment->tracking_key)) {
            BankTransaction::where('tracking_key', $payment->tracking_key)
                ->where('status', '!=', 'approved')
                ->update([
                    'status' => 'approved',
                ]);

            return;
        }

        if (empty($payment->reference) || empty($payment->bank_id)) {
            return;
        }

        BankTransaction::where('reference', $payment->reference)
            ->where('bank_id', $payment->bank_id)
            ->where('status', '!=', 'approved')
            ->update([
                'status' => 'approved',
            ]);
    }
}
