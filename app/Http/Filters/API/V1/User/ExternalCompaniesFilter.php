<?php

namespace App\Http\Filters\API\V1\User;

use App\Http\Filters\Filter;
use App\Http\Requests\API\V1\User\IndexRequest;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class ExternalCompaniesFilter extends Filter
{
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
     * Filter the companies by active flag.
     */
    public function active(string $active): Builder
    {
        return $this->builder->where('is_active', filter_var($active, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE));
    }

    /**
     * Filter companies by their latest opinion's/32d reviewed_at date.
     *
     * @param array $expired
     * @return Builder
     */
    public function expired(array $expired): Builder
    {
        $hasOpinion = isset($expired['32d']) && filter_var($expired['32d'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        $hasTsc = isset($expired['csf']) && filter_var($expired['csf'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

        if ($hasOpinion && $hasTsc) {
            return $this->builder->where(function (Builder $builder) {
                return $builder->whereHas('opinions', function (Builder $query) {
                    $query->where('reviewed_at', '<=', Carbon::now()->subMonths(3));
                })->orWhereHas('taxSituationCertificates', function (Builder $query) {
                    $query->where('reviewed_at', '<=', Carbon::now()->subMonths(3));
                });
            });
        }

        if ($hasOpinion) {
            $this->builder->whereHas('opinions', function (Builder $query) {
                $query->where('reviewed_at', '<=', Carbon::now()->subMonths(3));
            });
        }

        if ($hasTsc) {
            return $this->builder->whereHas('taxSituationCertificates', function (Builder $query) {
                $query->where('reviewed_at', '<=', Carbon::now()->subMonths(3));
            });
        }

        return $this->builder;
    }

    /**
     * Filter companies by their opinion's/32d when missing.
     *
     * @param array $missing
     * @return Builder
     */
    public function missing(array $missing): Builder
    {
        $hasOpinion = isset($missing['32d']) && filter_var($missing['32d'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        $hasTsc = isset($missing['csf']) && filter_var($missing['csf'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

        if ($hasOpinion && $hasTsc) {
            return $this->builder->where(function (Builder $builder) {
                return $builder->whereDoesntHave('opinions')->orWhereDoesntHave('taxSituationCertificates');
            });
        }

        if ($hasOpinion) {
            return $this->builder->whereDoesntHave('opinions');
        }

        if ($hasTsc) {
            return $this->builder->whereDoesntHave('taxSituationCertificates');
        }

        return $this->builder;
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
     * Filter the companies by the user who created them.
     */
    public function createdBy(string $user): Builder
    {
        return $this->builder->where('created_by', $user);
    }

    /**
     * Filter the companies by industry.
     */
    public function industry(string $industry): Builder
    {
        return $this->builder->where('industry_id', $industry);
    }

    /**
     * Filter the companies by entity.
     */
    public function entityType(string $type): Builder
    {
        return $this->builder->where('entity_type', $type);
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

    /**
     * Filter the companies by type.
     */
    public function type(string $type): Builder
    {
        return $this->builder->where('type', $type);
    }
}
