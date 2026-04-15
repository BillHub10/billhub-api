<?php

namespace App\Http\Filters\API\V1\Transaction;

use App\Http\Filters\Filter;
use App\Http\Requests\API\V1\Transaction\IndexRequest;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class TransactionFilter extends Filter
{
    /**
     * Defaults.
     *
     * @var string[]
     */
    protected array $orderBy = [
        'id' => 'desc',
    ];

    /**
     * Sortable columns for this filter.
     *
     * @var array|string[]
     */
    protected array $sortableColumns = [
        'id',
        'amount',
        'reference',
        'status',
        'type',
        'transfer_type',
        'tracking_id',
        'created_at',
        'updated_at',
    ];

    /**
     * Initialize a new filter instance.
     *
     * @return void
     */
    public function __construct(IndexRequest $request)
    {
        parent::__construct($request);
    }

    /**
     * Apply.
     *
     * @param Builder $builder
     * @param array $filterable
     * @return Builder
     */
    public function apply(Builder $builder, array $filterable = []): Builder
    {
        parent::apply($builder, $filterable);

        // If no sort param is provided, apply a default sort
        if (! $this->request->filled('sort_by')) {
            $this->builder->orderBy('created_at', 'desc');
        }

        return $this->builder;
    }

    /**
     * Filter the transactions by the given amount.
     */
    public function account(string $account): Builder
    {
        return $this->builder->where(function ($query) use ($account) {
            return $query->where('from_account_id', $account)
                ->orWhere('to_account_id', $account);
        });
    }

    /**
     * Filter the transactions by the given amount.
     */
    public function amount(string $amount): Builder
    {
        return $this->builder->where('amount', $amount);
    }

    /**
     * Filter the transactions by assimilated flag.
     */
    public function assimilated(string $assimilated): Builder
    {
        return $this->builder->where('is_assimilated', filter_var($assimilated, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE));
    }

    /**
     * Filter the transactions by corporate card flag.
     */
    public function corporateCard(string $corporateCard): Builder
    {
        return $this->builder->where('is_corporate_card', filter_var($corporateCard, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE));
    }

    /**
     * Filter the transactions by dispersion flag.
     */
    public function dispersion(string $dispersion): Builder
    {
        return $this->builder->where('is_dispersion', filter_var($dispersion, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE));
    }

    /**
     * Filter the transactions by the given statuses.
     */
    public function statuses(array|string $statuses = []): Builder
    {
        return $this->builder->whereIn('status', is_string($statuses) ? [$statuses] : $statuses);
    }

    /**
     * Filter the transactions by the given status.
     */
    public function status(string $status, bool $not = false): Builder
    {
        if ($not) {
            return $this->builder->whereNot('status', $status);
        }

        return $this->builder->where('status', $status);
    }

    /**
     * Filter the transactions by the given types.
     */
    public function transferType(string $transferType): Builder
    {
        return $this->builder->where('transfer_type', $transferType);
    }

    /**
     * Filter the transactions by the given types.
     */
    public function transferTypes(array|string $transferTypes = []): Builder
    {
        return $this->builder->whereIn('transfer_type', is_string($transferTypes) ? [$transferTypes] : $transferTypes);
    }

    /**
     * Filter the transactions by the given types.
     */
    public function types(array|string $types = []): Builder
    {
        return $this->builder->whereIn('type', is_string($types) ? [$types] : $types);
    }

    /**
     * Filter the transactions by the given type.
     */
    public function type(string $type, bool $not = false): Builder
    {
        if ($type === 'all') {
            return $this->builder;
        }

        if ($type === 'income') {
            $id = $this->request->input('account') ?? $this->request->input('id');
            return $this->builder->where('to_account_id', $id);
        }

        if ($type === 'outcome') {
            $id = $this->request->input('account') ?? $this->request->input('id');
            return $this->builder->where('from_account_id', $id);
        }

        if ($not) {
            return $this->builder->whereNot('type', $type);
        }

        return $this->builder->where('type', $type);
    }

    /**
     * Filter the transactions by reference.
     */
    public function reference(int $reference): Builder
    {
        return $this->builder->where('reference', $reference);
    }

    /**
     * Filter the transactions by the given date.
     */
    public function date(string $date): Builder
    {
        $start = Carbon::createFromFormat('Y-m-d', $date)->startOfDay();
        $end = Carbon::createFromFormat('Y-m-d', $date)->endOfDay();

        return $this->builder->whereBetween('created_at', [$start, $end]);
    }

    /**
     * Filter the transactions by the given start date.
     */
    public function start(?string $start = null): Builder
    {
        $date = Carbon::createFromFormat('Y-m-d H:i:s', $start);

        return $this->builder->where('created_at', '>=', $date);
    }

    /**
     * Filter the transactions by the given end date.
     */
    public function end(?string $end = null): Builder
    {
        $date = Carbon::createFromFormat('Y-m-d H:i:s', $end);

        return $this->builder->where('created_at', '<=', $date);
    }

    /**
     * Filter the transactions by period.
     */
    public function period(string $period): Builder
    {
        if ($period === 'all') {
            return $this->builder;
        }

        $start = Carbon::createFromFormat('Y-m', $period)->startOfMonth();
        $end = Carbon::createFromFormat('Y-m', $period)->endOfMonth();

        return $this->builder
            ->where('created_at', '>=', $start)
            ->where('created_at', '<=', $end);
    }

    /**
     * Filter the transactions by tracking ID.
     */
    public function trackingId(string $trackingId): Builder
    {
        return $this->builder->where('tracking_id', $trackingId);
    }
}
