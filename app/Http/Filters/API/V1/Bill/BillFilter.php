<?php

namespace App\Http\Filters\API\V1\Bill;

use App\Http\Filters\Filter;
use App\Http\Requests\API\V1\Account\IndexRequest;
use Illuminate\Database\Eloquent\Builder;

class BillFilter extends Filter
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
     * Filter the bills by the given areas.
     *
     * @param array $areas
     * @return Builder
     */
    public function areas(array $areas = []): Builder
    {
        return $this->builder->whereHas('activeAreaStatuses.area', function (Builder $builder) use ($areas) {
            return $builder->whereIn('code', $areas);
        });
    }

    /**
     * Filter the bills by the given area.
     *
     * @param string $area
     * @return Builder
     */
    public function area(string $area): Builder
    {
        return $this->builder->whereHas('activeAreaStatuses.area', function (Builder $builder) use ($area) {
            return $builder->where('code', $area);
        });
    }

    /**
     * Filter the bills by the given client.
     *
     * @param string $client
     * @return Builder
     */
    public function client(string $client): Builder
    {
        return $this->builder->where('client_id', $client);
    }

    /**
     * Filter the bills by relevance.
     *
     * @param string $relevance
     * @return Builder
     */
    public function relevance(string $relevance): Builder
    {
        return $this->builder->where('relevance', $relevance);
    }

    /**
     * Filter the bills by the given company.
     *
     * @param string $company
     * @return Builder
     */
    public function company(string $company): Builder
    {
        return $this->builder->where('company_id', $company);
    }

    /**
     * Filter the bills by "is_draft" flag.
     *
     * @param string $draft
     * @return Builder
     */
    public function draft(string $draft): Builder
    {
        return $this->builder->where('is_draft', filter_var($draft, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE));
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
     * Filter the bills by the given industry.
     *
     * @param string $industry
     * @return Builder
     */
    public function industry(string $industry): Builder
    {
        return $this->builder->where('industry_id', $industry);
    }

    /**
     * Filter the bills by the given template.
     *
     * @param string $template
     * @return Builder
     */
    public function template(string $template): Builder
    {
        return $this->builder->where('template_id', $template);
    }

    /**
     * Filter the bills by the given types.
     *
     * @param array $types
     * @return Builder
     */
    public function types(array $types = []): Builder
    {
        return $this->builder->whereIn('type', $types);
    }

    /**
     * Filter the bills by the given type.
     *
     * @param string $type
     * @return Builder
     */
    public function type(string $type): Builder
    {
        return $this->builder->where('type', $type);
    }

    /**
     * Filter the bills by return type.
     *
     * @param string $type
     * @return Builder
     */
    public function returnType(string $type): Builder
    {
        return $this->builder->whereHas('returns', function (Builder $builder) use ($type) {
            return $builder->where('type', $type);
        });
    }

    /**
     * Filter the bills by the given status.
     *
     * @param string $status
     * @return Builder
     */
    public function status(string $status): Builder
    {
        return $this->builder->whereHas('activeAreaStatuses.status', function (Builder $builder) use ($status) {
            return $builder->where('code', $status);
        });
    }
}
