<?php

namespace App\Http\Filters\API\V1\SAT;

use App\Http\Filters\Filter;
use App\Http\Requests\API\V1\SAT\Article69Request;
use Illuminate\Database\Eloquent\Builder;

class RegimeFilter extends Filter
{
    /**
     * Sortable columns for this filter.
     *
     * @var string[]
     */
    protected array $sortableColumns = [
        'id',
        'updated_at',
        'created_at',
    ];

    /**
     * Initialize a new filter instance.
     *
     * @param Article69Request $request
     * @return void
     */
    public function __construct(Article69Request $request)
    {
        parent::__construct($request);
    }

    /**
     * Filter the records by status.
     *
     * @param string $status
     * @return Builder
     */
    public function entityType(string $status): Builder
    {
        return $this->builder->where('entity_type', $status);
    }
}
