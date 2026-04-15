<?php

namespace App\Exports\Bill\Account\Santander;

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
     * Constructor.
     *
     * @param Collection $collection
     */
    public function __construct(Collection $collection)
    {
        $this->internal = $collection;
        $this->external = $collection;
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
        ];
    }
}
