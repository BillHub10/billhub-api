<?php

namespace App\Http\Filters\API\V1\Industry;

use App\Http\Filters\Filter;
use App\Http\Requests\API\V1\Industry\GetRequest;
use App\Http\Requests\API\V1\Industry\IndexRequest;
use Illuminate\Database\Eloquent\Builder;

class CreditCycleFilter extends Filter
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
     * @param GetRequest $request
     */
    public function __construct(GetRequest $request)
    {
        parent::__construct($request);
    }

    /**
     * Filter by company.
     *
     * @param string $company
     * @return Builder
     */
    public function company(string $company): Builder
    {
        return $this->builder->whereHas('industry.companies', function (Builder $query) use ($company) {
            return $query->where('id', $company);
        });
    }
}
