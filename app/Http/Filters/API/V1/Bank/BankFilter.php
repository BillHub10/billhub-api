<?php

namespace App\Http\Filters\API\V1\Bank;

use App\Http\Filters\Filter;
use App\Http\Requests\API\V1\Bank\IndexRequest;
use Illuminate\Database\Eloquent\Builder;

class BankFilter extends Filter
{
    /**
     * Sortable columns for this filter.
     *
     * @var string[]
     */
    protected array $sortableColumns = [
        'id',
        'name',
        'code',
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
