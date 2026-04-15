<?php

namespace App\Exports\Bill\Return\Santander;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Illuminate\Support\Collection;

class SantanderExport implements WithMultipleSheets
{
    /**
     * Internal accounts.
     *
     * @var Collection
     */
    protected Collection $internal;

    /**
     * External accounts.
     *
     * @var Collection
     */
    protected Collection $external;

    /**
     * Credit cards.
     *
     * @var Collection
     */
    protected Collection $creditCards;

    /**
     * Constructor.
     *
     * @param Collection $collection
     */
    public function __construct(Collection $collection)
    {
        $this->partition($collection);
    }

    /**
     * Partition.
     *
     * @param Collection $collection
     * @return void
     */
    protected function partition(Collection $collection): void
    {
        [$internal, $external] = $collection->partition(function ($row) {
            return $this->isInternal($row['return']->to_external_account_id);
        });
        $this->internal = $internal;
        $this->external = $external;
        $this->creditCards = $collection;
    }

    /**
     * Check if account is internal.
     *
     * @param string $accountId
     * @return bool
     */
    protected function isInternal(string $accountId): bool
    {
        return preg_match('/^014\d{15}$/', $accountId) === 1;
    }

    /**
     * Sheets.
     *
     * @return array
     */
    public function sheets(): array
    {
        return [
            new SantanderInternalExport($this->internal),
            new SantanderExternalExport($this->external),
            new SantanderCreditCardExport($this->creditCards),
        ];
    }
}
