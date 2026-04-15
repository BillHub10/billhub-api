<?php

namespace App\Http\Filters\API\V1\BankTransaction;

use App\Http\Filters\Filter;
use App\Http\Requests\API\V1\BankAccount\IndexRequest;
use Illuminate\Database\Eloquent\Builder;

class BankTransactionFilter extends Filter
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
     * Filter the transactions by the "is_return" flag.
     *
     * @param string $return
     * @return Builder
     */
    public function return(string $return): Builder
    {
        return $this->builder->where('is_return', filter_var($return, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE));
    }

    /**
     * Bank account number.
     *
     * @param string $account
     * @return Builder
     */
    public function accountNumber(string $account): Builder
    {
        return $this->builder->where('account_number', $account);
    }

    /**
     * Bank.
     *
     * @param string $bank
     * @return Builder
     */
    public function bank(string $bank): Builder
    {
        return $this->builder->where('bank_id', $bank);
    }
}
