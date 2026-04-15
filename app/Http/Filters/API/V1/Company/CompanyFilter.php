<?php

namespace App\Http\Filters\API\V1\Company;

use App\Http\Filters\Filter;
use App\Http\Requests\API\V1\Company\IndexRequest;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class CompanyFilter extends Filter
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
     * Filter the companies by active flag.
     */
    public function active(string $active): Builder
    {
        return $this->builder->where('is_active', filter_var($active, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE));
    }

    /**
     * Filter the companies by disposable flag.
     */
    public function disposable(string $disposable): Builder
    {
        return $this->builder->where('is_disposable', filter_var($disposable, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE));
    }

    /**
     * Filter the companies by return flag.
     */
    public function return(string $return): Builder
    {
        return $this->builder->where('is_return', filter_var($return, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE));
    }

    /**
     * Filter the companies by internal flag.
     */
    public function internal(string $internal): Builder
    {
        return $this->builder->where('is_internal', filter_var($internal, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE));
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
     * Filter companies by company promoter.
     *
     * @param string $promoter
     * @return Builder
     */
    public function promoter(string $promoter): Builder
    {
        return $this->builder->when($this->request->input('type') === 'external', function (Builder $builder) use ($promoter) {
            return $builder->whereHas('promotersExternal', function ($query) use ($promoter) {
                $query->where('id', $promoter);
            });
        })->when($this->request->input('type') === 'internal', function (Builder $builder) use ($promoter) {
            return $builder->whereHas('promotersInternal', function ($query) use ($promoter) {
                $query->where('id', $promoter);
            });
        });
    }

    /**
     * Filter companies by leader.
     *
     * @param string $leader
     * @return Builder
     */
    public function leader(string $leader): Builder
    {
        return $this->builder->when($this->request->input('type') === 'external', function (Builder $builder) use ($leader) {
            return $builder->when($this->request->input('role') === 'promoter', function (Builder $query) use ($leader) {
                $query->whereHas('promotersExternal.helpDesks', function (Builder $query) use ($leader) {
                    return $query->where('help_desks.user_id', $leader);
                });
            });
        })->when($this->request->input('type') === 'internal', function (Builder $builder) use ($leader) {
            return $builder->when($this->request->input('role') === 'promoter', function (Builder $query) use ($leader) {
                $query->whereHas('promotersInternal.helpDesks', function (Builder $query) use ($leader) {
                    return $query->where('help_desks.user_id', $leader);
                });
            });
        });
    }

    /**
     * Filter the companies by status.
     *
     * @param string $status
     * @param bool $not
     * @return Builder
     */
    public function status(string $status, bool $not = false): Builder
    {
        if ($not) {
            return $this->builder->whereNot('status', $status);
        }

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

    /**
     * Filter the companies by usage.
     */
    public function usage(string $usage): Builder
    {
        return $this->builder->where('usage', $usage);
    }
}
