<?php

namespace App\Http\Filters\API\V1\Industry;

use App\Http\Filters\Filter;
use App\Http\Requests\API\V1\Industry\IndexRequest;
use Illuminate\Database\Eloquent\Builder;

class IndustryFilter extends Filter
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

    /**
     * Filter industries by type.
     *
     * @param string $type
     * @return Builder
     */
    public function type(string $type): Builder
    {
        return $this->builder->where('type', $type);
    }
}
