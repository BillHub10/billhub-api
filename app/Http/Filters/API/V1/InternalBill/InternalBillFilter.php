<?php

namespace App\Http\Filters\API\V1\InternalBill;

use App\Http\Filters\Filter;
use App\Http\Requests\API\V1\InternalBill\IndexRequest;
use Illuminate\Database\Eloquent\Builder;

class InternalBillFilter extends Filter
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
     * Filter the bills by the given ids.
     *
     * @param string|array $ids
     * @return Builder
     */
    public function internalIds(string|array $ids = []): Builder
    {
        if (is_string($ids)) {
            return $this->builder->whereIn('internal_id', explode(',', $ids));
        }

        return $this->builder->whereIn('internal_id', $ids);
    }

    /**
     * Filter bills by issuer.
     *
     * @param string $issuer
     * @return Builder
     */
    public function issuer(string $issuer): Builder
    {
        return $this->builder->where('issuer_company_id', $issuer);
    }

    /**
     * Filter bills by paid.
     *
     * @param string $paid  (paid | unpaid | partial)
     * @return Builder
     */
    public function payment_status(string $paid): Builder
    {
        return match ($paid) {
            'paid' => $this->builder->whereColumn('paid_amount', '>=', 'amount'),
            'unpaid' => $this->builder->where('paid_amount', 0),
            'partial' => $this->builder
                ->where('paid_amount', '>', 0)
                ->whereColumn('paid_amount', '<', 'amount'),

            default => $this->builder,
        };
    }

    /**
     * Filter bills by receiver.
     *
     * @param string $receiver
     * @return Builder
     */
    public function receiver(string $receiver): Builder
    {
        return $this->builder->where('receiver_company_id', $receiver);
    }

    /**
     * Filter bills by billing status.
     *
     * @param string $status
     * @return Builder
     */
    public function billingStatus(string $status): Builder
    {
        return $this->builder->where('billing_status', $status);
    }

    /**
     * Filter bills by status.
     *
     * @param string $status
     * @return Builder
     */
    public function status(string $status): Builder
    {
        return $this->builder->where('status', $status);
    }
}
