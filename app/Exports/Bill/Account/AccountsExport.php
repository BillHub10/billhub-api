<?php

namespace App\Exports\Bill\Account;

use App\Exports\Bill\Account\Banorte\BanorteExport;
use App\Exports\Bill\Account\Banregio\BanregioExport;
use App\Exports\Bill\Account\Generic\GenericExport;
use App\Exports\Bill\Account\Santander\SantanderExport;
use App\Http\Filters\API\V1\Bill\BillFilter;
use App\Models\Bill;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class AccountsExport
{
    /**
     * Export classes.
     *
     * @var string[]
     */
    protected array $exports = [
        'banorte' => BanorteExport::class,
        'banregio' => BanregioExport::class,
        'santander' => SantanderExport::class,
    ];

    /**
     * Filter.
     *
     * @var BillFilter
     */
    protected BillFilter $filter;

    /**
     * Bank.
     *
     * @var string
     */
    protected string $bank;

    /**
     * Constructor.
     *
     * @param BillFilter $filter
     * @param string $bank
     */
    public function __construct(BillFilter $filter, string $bank)
    {
        $this->filter = $filter;
        $this->bank = $bank;
    }

    /**
     * Make.
     *
     * @param BillFilter $filter
     * @param string $bank
     * @return static
     */
    public static function make(BillFilter $filter, string $bank): static
    {
        return new static($filter, $bank);
    }

    /**
     * Export.
     *
     * @return mixed
     */
    public function export(): mixed
    {
        if (array_key_exists($this->bank, $this->exports)) {
            $class = $this->exports[$this->bank];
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
