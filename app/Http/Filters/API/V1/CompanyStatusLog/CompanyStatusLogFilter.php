<?php

namespace App\Http\Filters\API\V1\CompanyStatusLog;

use App\Http\Filters\Filter;
use App\Http\Requests\API\V1\Company\IndexRequest;
use Illuminate\Database\Eloquent\Builder;

class CompanyStatusLogFilter extends Filter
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
     * Filter the companies by blacklist.
     */
    public function blacklist(string $blacklist): Builder
    {
        return $this->builder->where('blacklist', $blacklist);
    }

    /**
     * Filter the companies by blacklist flag.
     */
    public function isBlacklisted(string $isBlacklisted): Builder
    {
        if (filter_var($isBlacklisted, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE)) {
            return $this->builder->whereNotNull('blacklist');
        }

        return $this->builder->whereNull('blacklist');
    }

    /**
     * Filter companies by created_at date.
     *
     * @param array|string $dates
     * @return Builder
     */
    public function createdAt(array|string $dates): Builder
    {
        if (is_string($dates)) {
            return $this->builder->whereDate('created_at', $dates);
        }

        if (is_array($dates)) {
            if (isset($dates['from']) && isset($dates['to'])) {
                return $this->builder->where(function (Builder $builder) use ($dates) {
                    return $builder
                        ->whereDate('created_at', '>=', $dates['from'])
                        ->whereDate('created_at', '<=', $dates['to']);
                });
            }
            if (isset($dates['from'])) {
                return $this->builder->whereDate('created_at', '>=', $dates['from']);
            }
            if (isset($dates['to'])) {
                return $this->builder->whereDate('created_at', '<=', $dates['to']);
            }
        }

        return $this->builder;
    }

    /**
     * Filter the companies by status.
     */
    public function status(string $status): Builder
    {
        return $this->builder->where('status', $status);
    }

    /**
     * Filter the companies by statuses.
     */
    public function statuses(array $statuses): Builder
    {
        return $this->builder->whereIn('status', $statuses);
    }
}
