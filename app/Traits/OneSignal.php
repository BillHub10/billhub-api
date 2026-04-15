<?php

namespace App\Traits;

use App\Jobs\AddUserToOneSignal;

trait OneSignal
{
    /**
     * Queue a job to add user to OneSignal.
     *
     * @return void
     */
    public function toOneSignal(): void
    {
        AddUserToOneSignal::dispatch($this);
    }
}
