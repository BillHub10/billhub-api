<?php

namespace App\Http\Filters\API\V1\DailySalesTotal;

use App\Http\Filters\Filter;
use App\Http\Requests\API\V1\DailySalesTotal\IndexRequest;
use Illuminate\Database\Eloquent\Builder;

class DailySalesTotalFilter extends Filter
{
    /**
     * Create a new filter instance.
     *
     * @param  IndexRequest  $request
     */
    public function __construct(IndexRequest $request)
    {
        parent::__construct($request);
    }

    /**
     * Filter by company.
     */
    public function company(string $companyId): Builder
    {
        return $this->builder->where('company_id', $companyId);
    }

    /**
     * Filter from date.
     */
    public function fromDate(string $date): Builder
    {
        return $this->builder->whereDate('date', '>=', $date);
    }

    /**
     * Filter to date.
     */
    public function toDate(string $date): Builder
    {
        return $this->builder->whereDate('date', '<=', $date);
    }

    /**
     * Filter by year.
     *
     * @param string $year
     * @return Builder
     */
    public function year(string $year): Builder
    {
        return $this->builder->whereYear('date', $year);
    }

    /**
     * Filter by month.
     *
     * @param string $month
     * @return Builder
     */
    public function month(string $month): Builder
    {
        return $this->builder->whereMonth('date', $month);
    }

    /**
     * Filter by date.
     *
     * @param string $date
     * @return Builder
     */
    public function date(string $date): Builder
    {
        return $this->builder->whereDate('date', $date);
    }

}
