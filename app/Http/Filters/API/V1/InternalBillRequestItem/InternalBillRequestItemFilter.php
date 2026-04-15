<?php

namespace App\Http\Filters\API\V1\InternalBillRequestItem;

use App\Http\Filters\Filter;
use App\Http\Requests\API\V1\InternalBillRequestItem\IndexRequest;
use Illuminate\Database\Eloquent\Builder;

class InternalBillRequestItemFilter extends Filter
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
