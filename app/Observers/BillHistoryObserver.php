<?php

namespace App\Observers;

use App\Models\BillHistory;

class BillHistoryObserver
{
    /**
     * Handle the BillHistory "creating" event.
     *
     * @param BillHistory $history
     * @return void
     */
    public function creating(BillHistory $history): void
    {
        $latest = BillHistory::where('bill_id', $history->bill_id)
            ->orderBy('created_at', 'desc')
            ->first();

        if ($latest && $latest->area_id === $history->area_id) {
            $history->user_id = $latest->user_id;
            $history->assigned_at = $latest->released_at;
        }
    }
}
