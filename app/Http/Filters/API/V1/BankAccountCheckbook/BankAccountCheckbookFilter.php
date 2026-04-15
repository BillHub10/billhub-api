<?php

namespace App\Http\Filters\API\V1\BankAccountCheckbook;

use App\Http\Filters\Filter;
use App\Http\Requests\API\V1\BankAccountCheckbook\IndexRequest;
use Illuminate\Database\Eloquent\Builder;

class BankAccountCheckbookFilter extends Filter
{
    /**
     * Sortable columns for this filter.
     *
     * @var string[]
     */
    protected array $sortableColumns = [
        'id',
        'id',
        'name',
        'check_start',
        'check_end',
        'issued_at',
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
     * Filter the checkbooks by is_active flag.
     *
     * @param string $active
     * @return Builder
     */
    public function active(string $active): Builder
    {
        return $this->builder->where('is_active', filter_var($active, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE));
    }
}
