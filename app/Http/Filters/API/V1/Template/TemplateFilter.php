<?php

namespace App\Http\Filters\API\V1\Template;

use App\Http\Filters\Filter;
use App\Http\Requests\API\V1\Template\IndexRequest;
use Illuminate\Database\Eloquent\Builder;

class TemplateFilter extends Filter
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
     * @param IndexRequest $request
     * @return void
     */
    public function __construct(IndexRequest $request)
    {
        parent::__construct($request);
    }
}
