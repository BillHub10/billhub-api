<?php

namespace App\Observers;

use App\Models\InternalBillRequest;

class InternalBillRequestObserver
{
    /**
     * Handle the InternalBill "creating" event.
     *
     * @param InternalBillRequest $bill
     * @return void
     */
    public function creating(InternalBillRequest $bill): void
    {
        $this->generateInternalId($bill);
    }

    /**
     * Generate internal ID for the bill.
     *
     * @param InternalBillRequest $bill
     * @return void
     */
    private function generateInternalId(InternalBillRequest $bill): void
    {
        $latest = InternalBillRequest::query()
            ->whereNotNull('internal_id')
            ->orderByDesc('created_at')
            ->value('internal_id');

        if ($latest && preg_match('/S-(\d+)/', $latest, $matches)) {
            $nextNumber = (int) $matches[1] + 1;
        } else {
            $nextNumber = 1;
        }

        $bill->internal_id = 'S-' . str_pad($nextNumber, 7, '0', STR_PAD_LEFT);
    }
}
