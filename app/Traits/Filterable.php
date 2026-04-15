<?php

namespace App\Traits;

use App\Http\Filters\Filter;
use Illuminate\Database\Eloquent\Builder;

trait Filterable
{
    /**
     * Apply all relevant filters.
     *
     * @param Builder $query
     * @param Filter $filter
     * @return Builder
     */
    public function scopeFilter(Builder $query, Filter $filter): Builder
    {
        return $filter->apply($query, $this->getFilterableAttributes());
    }

    /**
     * Get sortable attributes.
     *
     * @return array
     */
    public function getFilterableAttributes(): array
    {
        return $this->filterable ?? [];
    }
}
