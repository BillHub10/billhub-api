<?php

namespace App\Http\Filters\API\V1\Country;

use App\Http\Filters\Filter;
use App\Http\Requests\API\V1\Country\IndexRequest;

class CountryFilter extends Filter
{
    /**
     * Sortable columns for this filter.
     *
     * @var string[]
     */
    protected array $sortableColumns = [
        'id',
        'created_at',
        'updated_at',
    ];

    /**
     * Initialize a new filter instance.
     *
     * @param IndexRequest $request
     * @return void
     */
    public function __construct(IndexRequest $request)
    {
        parent::__construct($request);
    }
}
