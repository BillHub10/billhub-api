<?php

namespace App\Exports;

use App\Http\Filters\API\V1\Bill\BillFilter;
use App\Models\Bill;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ReturnsExport implements FromCollection, ShouldAutoSize, WithEvents, WithHeadings, WithMapping, WithStyles
{
    /**
     * Filter.
     *
     * @var BillFilter
     */
    protected BillFilter $filter;

    /**
     * Bill ID.
     *
     * @var string|null
     */
    protected ?string $currentBillId = null;

    /**
     * Bottom border indexes.
     *
     * @var array
     */
    protected array $bottomBorderIndexes = [];

    /**
     * Row index.
     *
     * @var int
     */
    protected int $excelRowIndex = 2;

    /**
     * Constructor.
     *
     * @param BillFilter $filter
     */
    public function __construct(BillFilter $filter)
    {
        $this->filter = $filter;
    }

    /**
     * Headings.
     *
     * @return array
     */
    public function headings(): array
    {
        return [
            __('bill.exports.returns.headings.id'),
            __('bill.exports.returns.headings.issue_date'),
            __('bill.exports.returns.headings.receiver_rfc'),
            __('bill.exports.returns.headings.receiver_name'),
            __('bill.exports.returns.headings.return_type'),
            __('bill.exports.returns.headings.amount'),
            __('bill.exports.returns.headings.bank'),
            __('bill.exports.returns.headings.transfer_type'),
            __('bill.exports.returns.headings.account_number'),
        ];
    }

    /**
     * Collection.
     *
     * @return Collection
     */
    public function collection(): Collection
    {
        $request = $this->filter->getRequest();

        $billsQuery = Bill::query()
            ->when(!empty($request['query']), function ($query) use ($request) {
                $query = Bill::search($request['query'])->query(fn ($q) => $q);
            }, fn ($query) => Bill::filter($this->filter))
            ->when($request->user()->hasRole(['billing.staff', 'leader', 'operation.staff']), function (Builder $query) use ($request) {
                $query->whereIn('help_desk_id', function ($pivot) use ($request) {
                    $pivot->select('help_desk_id')
                        ->from('help_desk_user')
                        ->where('user_id', $request->user()->id);
                });
            })
            ->when($request->user()->hasRole('promoter'), function (Builder $query) use ($request) {
                $query->where('causer_id', $request->user()->id);
            })
            ->when($request->user()->hasRole('verification.staff'), function (Builder $query) use ($request) {
                $query->whereIn('company_id', function ($pivot) use ($request) {
                    $pivot->select('company_id')
                        ->from('user_company')
                        ->where('user_id', $request->user()->id);
                });
            })
            ->with([
                'client.company',
                'company',
                'status',
            ]);

        $bills = $billsQuery->get();

        $rows = collect();

        foreach ($bills as $bill) {
            foreach ($bill->returns as $index => $return) {
                $rows->push([
                    'bill' => $bill,
                    'return' => $return,
                ]);

                if ($index === count($bill->returns) - 1) {
                    $this->bottomBorderIndexes[] = $this->excelRowIndex;
                }

                $this->excelRowIndex++;
            }
        }

        return $rows;
    }

    /**
     * Mapping.
     *
     * @param $row
     * @return array
     */
    public function map($row): array
    {
        if (empty($row['bill']) || empty($row['return'])) {
            return array_fill(0, 25, '');
        }

        $bill = $row['bill'];
        $return = $row['return'];

        return [
            $bill->internal_id,
            $bill->created_at->format('Y-m-d'),
            $bill->client->company->rfc,
            $bill->client->company->name,
            __("bill.returns.types.$return->type"),
            $return->amount,
            $return->bank_name,
            __("bill.returns.transfer.types.$return->transfer_type"),
            $return->to_external_account_id,
        ];
    }

    /**
     * Register events.
     *
     * @return mixed
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                foreach ($this->bottomBorderIndexes as $rowIndex) {
                    $event->sheet->getDelegate()->getStyle("A{$rowIndex}:Y{$rowIndex}")->applyFromArray([
                        'borders' => [
                            'bottom' => [
                                'borderStyle' => Border::BORDER_THICK,
                                'color' => ['rgb' => '000000'],
                            ],
                        ],
                    ]);
                }
            },
        ];
    }

    /**
     * Apply styles to the sheet.
     *
     * @param Worksheet $sheet
     * @return array
     */
    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => [
                    'bold' => true,
                ],
            ],
        ];
    }
}
