<?php

namespace App\Http\Filters\API\V1\Assignment;

use App\Http\Filters\Filter;
use App\Http\Requests\API\V1\Assignment\IndexRequest;
use Illuminate\Database\Eloquent\Builder;

class AssignmentFilter extends Filter
{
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

    /**
     * Filter the assignments by active flag.
     */
    public function active(string $active): Builder
    {
        return $this->builder->where('is_active', filter_var($active, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE));
    }
}
