<?php

namespace App\Http\Filters\API\V1\Account;

use App\Http\Filters\Filter;
use App\Http\Requests\API\V1\Account\IndexRequest;
use Illuminate\Database\Eloquent\Builder;

class AccountFilter extends Filter
{
    /**
     * Sortable columns for this filter.
     *
     * @var string[]
     */
    protected array $sortableColumns = [
        'id',
        'name',
        'balance',
        'account_number',
        'created_at',
        'updated_at',
        'client.name',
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
     * Filter accounts by a single company ID.
     *
     * @param string $company
     * @return Builder
     */
    public function company(string $company): Builder
    {
        return $this->builder->whereHas('client.company', function (Builder $query) use ($company) {
            $query->where('id', $company);
        });
    }

    /**
     * Filter the accounts by the given types.
     *
     * @param array $types
     * @return Builder
     */
    public function types(array $types = []): Builder
    {
        return $this->builder->whereIn('type', $types);
    }

    /**
     * Filter the companies by return flag.
     */
    public function return(string $return): Builder
    {
        return $this->builder->where('is_return', filter_var($return, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE));
    }

    /**
     * Filter the accounts by commission flag.
     *
     * @param string $commissionOnly
     * @return Builder
     */
    public function commissionOnly(string $commissionOnly): Builder
    {
        return $this->builder->where('is_commission_only', filter_var($commissionOnly, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE));
    }

    /**
     * Filter the accounts by the given type.
     *
     * @param string $type
     * @return Builder
     */
    public function type(string $type): Builder
    {
        return $this->builder->where('type', $type);
    }
}
