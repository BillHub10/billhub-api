<?php

namespace App\Observers;

use App\Models\Account;
use Carbon\Carbon;

class AccountObserver
{
    /**
     * Handle the Account "creating" event.
     *
     * @param Account $account
     * @return void
     */
    public function creating(Account $account): void
    {
        do {
            $account->account_number = mt_rand(1000000000, 9999999999);
            $account->opened_at = Carbon::now();
        } while ($account->where('account_number', $account->account_number)->exists());
    }
}
