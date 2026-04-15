<?php

namespace App\Http\Filters\API\V1\Concept;

use App\Http\Filters\Filter;
use App\Http\Requests\API\V1\Concept\IndexRequest;
use Illuminate\Database\Eloquent\Builder;

class ConceptFilter extends Filter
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
     * Filter the concepts by company.
     *
     * @param string $company
     * @return Builder
     */
    public function company(string $company): Builder
    {
        return $this->builder->where('company_id', $company);
    }
}
