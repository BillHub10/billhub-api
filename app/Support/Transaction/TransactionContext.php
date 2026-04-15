<?php

namespace App\Support\Transaction;

class TransactionContext
{
    /**
     * Tracking id.
     *
     * @var string
     */
    public string $trackingId;

    /**
     * Extra data.
     *
     * @var array
     */
    public array $extra;

    public function __construct(string $trackingId, array $extra = [])
    {
        $this->trackingId = $trackingId;
        $this->extra = $extra;
    }
}
