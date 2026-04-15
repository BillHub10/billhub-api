<?php

namespace App\Exports\Bill\Return;

use App\Exports\Bill\Return\Afirme\AfirmeExport;
use App\Exports\Bill\Return\Cash\CashExport;
use App\Exports\Bill\Return\Generic\GenericExport;
use App\Exports\Bill\Return\Santander\SantanderExport;
use App\Http\Filters\API\V1\Bill\BillFilter;
use App\Models\Bill;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class ReturnsExport
{
    /**
     * Export classes.
     *
     * @var string[]
     */
    protected array $exports = [
        'afirme' => AfirmeExport::class,
        'banorte' => GenericExport::class,
        'banregio' => GenericExport::class,
        'santander' => SantanderExport::class,
    ];

    /**
     * Filter.
     *
     * @var BillFilter
     */
    protected BillFilter $filter;

    /**
     * Request.
     *
     * @var Request
     */
    protected Request $request;

    /**
     * Constructor.
     *
     * @param BillFilter $filter
     */
    public function __construct(BillFilter $filter)
    {
        $this->filter = $filter;
        $this->request = $filter->getRequest();
    }

    /**
     * Make.
     *
     * @param BillFilter $filter
     * @return static
     */
    public static function make(BillFilter $filter): static
    {
        return new static($filter);
    }

    /**
     * Export.
     *
     * @return mixed
     */
    public function export(): mixed
    {
        if ($this->request->get('return_type') === 'cash') {
            return new CashExport($this->collection());
        }

        if ($this->request->get('return_type') === 'transfer' && array_key_exists($this->request->get('bank'), $this->exports)) {
            $class = $this->exports[$this->request->get('bank')];
            return new $class($this->collection());
        }

        return new GenericExport($this->collection());
    }

    /**
     * Collection.
     *
     * @return Collection
     */
    public function collection(): Collection
    {
        $request = $this->filter->getRequest();

        $query = Bill::filter($this->filter)
            ->when($request->user()->hasRole(['billing.staff', 'leader', 'operation.staff']), function (Builder $query) use ($request) {
                return $query->whereIn('help_desk_id', function ($pivot) use ($request) {
                    $pivot->select('help_desk_id')
                        ->from('help_desk_user')
                        ->where('user_id', $request->user()->id);
                });
            })->when($request->user()->hasRole('promoter'), function (Builder $query) use ($request) {
                return $query->where('causer_id', $request->user()->id);
            })
            ->when($request->user()->hasRole('verification.staff'), function (Builder $query) use ($request) {
                return $query->whereIn('company_id', function ($pivot) use ($request) {
                    $pivot->select('company_id')
                        ->from('user_company')
                        ->where('user_id', $request->user()->id);
                });
            })
            ->with([
                'assignedUser.client.fees',
                'account',
                'area',
                'areaStatus.area',
                'areaStatus.status',
                'areaStatus.user',
                'client',
                'company',
                'returns.bank',
                'causer.client.fees',
                'status',
            ]);

        $bills = $query->get();

        $rows = collect();

        foreach ($bills as $bill) {
            foreach ($bill->returns as $return) {
                $rows->push([
                    'bill' => $bill,
                    'return' => $return,
                ]);
            }
        }

        return $rows;
    }
}
