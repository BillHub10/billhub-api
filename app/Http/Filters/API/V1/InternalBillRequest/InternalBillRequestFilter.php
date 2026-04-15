<?php

namespace App\Http\Filters\API\V1\InternalBillRequest;

use App\Http\Filters\Filter;
use App\Http\Requests\API\V1\InternalBillRequest\IndexRequest;
use Illuminate\Database\Eloquent\Builder;

class InternalBillRequestFilter extends Filter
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
     * Filter requests by receiver.
     *
     * @param string $receiver
     * @return Builder
     */
    public function receiver(string $receiver): Builder
    {
        return $this->builder->where('receiver_company_id', $receiver);
    }

    /**
     * Filter requests by area + status.
     *
     * @param string $status
     * @return Builder
     */
    public function areaStatus(string $status): Builder
    {
        $area = $this->request->get('area');

        return $this->builder->whereHas('areaStatuses', function (Builder $query) use ($status, $area) {

            $query->where('is_active', true);

            if ($area) {
                $query->whereHas('area', fn (Builder $q) => $q->where('code', $area));
            }

            $query->whereHas('status', fn (Builder $q) => $q->where('code', $status));
        });
    }

    /**
     * Filter requests by internal bills status.
     *
     * @param string $status
     * @return Builder
     */
    public function billStatus(string $status): Builder
    {
        return $this->builder->whereHas('bills', function (Builder $query) use ($status) {
            $query->where('status', $status);
        });
    }

    /**
     * Filter requests by payments status.
     *
     * @param string $status
     * @return Builder
     */
    public function paymentStatus(string $status): Builder
    {
        return $this->builder->whereHas('bills.payments', function (Builder $query) use ($status) {
            $query->where('status', $status);
        });
    }

    /**
     * Filter requests by status.
     *
     * @param string $status
     * @return Builder
     */
    public function status(string $status): Builder
    {
        return $this->builder->where('status', $status);
    }

    /**
     * Filter requests by type.
     *
     * @param string $type
     * @return Builder
     */
    public function type(string $type): Builder
    {
        return $this->builder->where('type', $type);
    }
}
