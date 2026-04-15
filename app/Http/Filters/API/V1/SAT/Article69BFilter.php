<?php

namespace App\Http\Filters\API\V1\SAT;

use App\Http\Filters\Filter;
use App\Http\Requests\API\V1\SAT\Article69BRequest;
use Illuminate\Database\Eloquent\Builder;

class Article69BFilter extends Filter
{
    /**
     * Sortable columns for this filter.
     *
     * @var string[]
     */
    protected array $sortableColumns = [
        'id',
        'rfc',
        'name',
        'status',
        'updated_at',
        'created_at',
    ];

    /**
     * Initialize a new filter instance.
     *
     * @param Article69BRequest $request
     * @return void
     */
    public function __construct(Article69BRequest $request)
    {
        parent::__construct($request);
    }

    /**
     * Filter the records by status.
     *
     * @param string $status
     * @return Builder
     */
    public function status(string $status): Builder
    {
        return $this->builder->where('status', $status);
    }
}
