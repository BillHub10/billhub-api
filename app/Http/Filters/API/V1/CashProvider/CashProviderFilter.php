<?php

namespace App\Http\Filters\API\V1\CashProvider;

use App\Http\Filters\Filter;
use App\Http\Requests\API\V1\CashProvider\IndexRequest;
use Illuminate\Database\Eloquent\Builder;

class CashProviderFilter extends Filter
{
    /**
     * Sortable columns for this filter.
     *
     * @var string[]
     */
    protected array $sortableColumns = [
        'id',
        'name',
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
     * Filter by active/inactive flag.
     *
     * @param string $active
     * @return Builder
     */
    public function active(string $active): Builder
    {
        return $this->builder->where('is_active', filter_var($active, FILTER_VALIDATE_BOOLEAN));
    }

    /**
     * Filter by delivery_times JSON array.
     * e.g. ?delivery_times=12h
     *
     * @param string $value
     * @return Builder
     */
    public function deliveryTimes(string $value): Builder
    {
        return $this->builder->whereJsonContains('delivery_times', $value);
    }

    /**
     * Filter by company id (pivot table many-to-many).
     * e.g. ?company_id=uuid
     *
     * @param string $company
     * @return Builder
     */
    public function company(string $company): Builder
    {
        return $this->builder->whereHas('companies', function (Builder $query) use ($company) {
            $query->where('companies.id', $company);
        });
    }
}
