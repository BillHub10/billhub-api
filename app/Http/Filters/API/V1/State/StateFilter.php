<?php

namespace App\Http\Filters\API\V1\State;

use App\Http\Filters\Filter;
use App\Http\Requests\API\V1\State\IndexRequest;

class StateFilter extends Filter
{
    /**
     * Sortable columns for this filter.
     *
     * @var string[]
     */
    protected array $sortableColumns = [
        'id',
        'name',
        'updated_at',
        'created_at',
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
