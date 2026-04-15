<?php

namespace App\Http\Filters\API\V1\BankAccount;

use App\Http\Filters\Filter;
use Illuminate\Database\Eloquent\Builder;

class BankAccountFilter extends Filter
{
    /**
     * Sortable columns for this filter.
     *
     * @var string[]
     */
    protected array $sortableColumns = [
        'id',
        'balance',
        'account_number',
        'created_at',
        'updated_at',
        'client.name',
    ];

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
     * Filter the accounts by active flag.
     *
     * @param string $active
     * @return Builder
     */
    public function active(string $active): Builder
    {
        return $this->builder->where('is_active', filter_var($active, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE));
    }

    /**
     * Filter the accounts by internal flag.
     *
     * @param string $internal
     * @return Builder
     */
    public function internal(string $internal): Builder
    {
        return $this->builder->where('is_internal', filter_var($internal, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE));
    }

    /**
     * Filter the accounts by investment flag.
     *
     * @param string $investment
     * @return Builder
     */
    public function investment(string $investment): Builder
    {
        return $this->builder->where('is_investment', filter_var($investment, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE));
    }

    /**
     * Filter the accounts by active flag.
     *
     * @param string $active
     * @return Builder
     */
    public function activeCompany(string $active): Builder
    {
        return $this->builder->whereHas('client.company', function (Builder $query) use ($active) {
            return $query->where('is_active', filter_var($active, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE));
        });
    }

    /**
     * Filter the companies by return flag.
     *
     * @param string $return
     * @return Builder
     */
    public function return(string $return): Builder
    {
        return $this->builder->where('is_return', filter_var($return, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE));
    }

    /**
     * Filter the transactions by the given statuses.
     *
     * @param array|string $statuses
     * @return Builder
     */
    public function statuses(array|string $statuses = []): Builder
    {
        return $this->builder->whereHas('statuses', function (Builder $query) use ($statuses) {
            return $query->whereIn('status', $statuses);
        });
    }

    /**
     * Filter the accounts by bank.
     *
     * @param string $bank
     * @return Builder
     */
    public function bank(string $bank): Builder
    {
        return $this->builder->where('bank_id', $bank);
    }

    /**
     * Filter the accounts by usages.
     *
     * @param string $usage
     * @return Builder
     */
    public function usage(string $usage): Builder
    {
        return $this->builder->where('usage', $usage);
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
}
