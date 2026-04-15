<?php

namespace App\Http\Filters\API\V1\Client;

use App\Http\Filters\Filter;
use App\Http\Requests\API\V1\Concept\IndexRequest;
use Illuminate\Database\Eloquent\Builder;

class ClientFilter extends Filter
{
    /**
     * Sortable columns for this filter.
     *
     * @var string[]
     */
    protected array $sortableColumns = [
        'id',
        'client_number',
        'type',
        'name',
        'lastname',
        'nickname',
        'mobile',
        'balance',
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
     * Filter clients by role.
     *
     * @param string $role
     * @return Builder
     */
    public function role(string $role): Builder
    {
        return $this->builder->whereHas('user.roles', function (Builder $builder) use ($role) {
            return $builder->where('name', $role);
        });
    }

    /**
     * Filter clients by created_at date.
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
     * Filter clients by opinion status.
     *
     * @param string $status
     * @return Builder
     */
    public function opinionStatus(string $status): Builder
    {
        return $this->builder->whereHas('company', function (Builder $builder) use ($status) {
            return $builder->where('opinion_status', $status);
        });
    }

    /**
     * Filter clients by company type.
     *
     * @param string $type
     * @return Builder
     */
    public function companyType(string $type): Builder
    {
        return $this->builder->whereHas('company', function (Builder $builder) use ($type) {
            return $builder->where('type', $type);
        });
    }

    /**
     * Filter clients by type.
     *
     * @param string $type
     * @return Builder
     */
    public function type(string $type): Builder
    {
        return $this->builder->where('type', $type);
    }
}
