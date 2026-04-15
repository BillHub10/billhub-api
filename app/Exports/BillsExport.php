<?php

namespace App\Exports;

use App\Http\Filters\API\V1\Bill\BillFilter;
use App\Http\Resources\API\V1\Bill\BillResource;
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
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class BillsExport implements FromCollection, ShouldAutoSize, WithEvents, WithHeadings, WithMapping, WithStyles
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
     * Current row index.
     *
     * @var int
     */
    protected int $currentRow = 0;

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
            __('bill.exports.bills.headings.id'),
            __('bill.exports.bills.headings.type'),
            __('bill.exports.bills.headings.payment_condition'),
            __('bill.exports.bills.headings.currency'),
            __('bill.exports.bills.headings.issue_date'),
            __('bill.exports.bills.headings.issuer_rfc'),
            __('bill.exports.bills.headings.issuer_name'),
            __('bill.exports.bills.headings.receiver_rfc'),
            __('bill.exports.bills.headings.receiver_name'),
            __('bill.exports.bills.headings.address'),
            __('bill.exports.bills.headings.regime'),
            __('bill.exports.bills.headings.concept_id'),
            __('bill.exports.bills.headings.concept'),
            __('bill.exports.bills.headings.unit'),
            __('bill.exports.bills.headings.qty'),
            __('bill.exports.bills.headings.notes'),
            __('bill.exports.bills.headings.subtotal'),
            __('bill.exports.bills.headings.discount'),
            __('bill.exports.bills.headings.vat'),
            __('bill.exports.bills.headings.total'),
            __('bill.exports.bills.headings.cfdi_usage'),
            __('bill.exports.bills.headings.payment_method'),
            __('bill.exports.bills.headings.payment_way'),
            __('bill.exports.bills.headings.email'),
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

        $query = Bill::filter($this->filter)
            ->when($request->user()->hasRole(['billing.staff']), function (Builder $query) use ($request) {
                return $query->whereIn('company_id', function ($pivot) use ($request) {
                    $pivot->select('company_id')
                        ->from('user_company')
                        ->where('user_id', $request->user()->id);
                });
            })
            ->when($request->user()->hasRole(['leader', 'operation.staff']), function (Builder $query) use ($request) {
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
                'account',
                'areaStatuses.area',
                'areaStatuses.status',
                'client.company',
                'company',
                'concepts',
                'causer.client.fees',
            ]);

        $bills = $query->get();

        $rows = collect();

        foreach ($bills as $bill) {
            foreach ($bill->concepts as $index => $concept) {
                $rows->push([
                    'bill' => $bill,
                    'concept' => $concept,
                ]);

                if ($index === count($bill->concepts) - 1) {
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
        if (empty($row['bill']) || empty($row['concept'])) {
            return array_fill(0, 25, '');
        }

        $bill = $row['bill'];
        $concept = $row['concept'];

        if ($this->currentBillId !== $bill->internal_id) {
            $this->currentRow = 0;
        }

        $this->currentBillId = $bill->internal_id;

        $hide = $this->currentRow !== 0;

        $this->currentRow++;

        return [
            $hide ? '' : $bill->internal_id,
            $hide ? '' : 'Factura',
            $hide ? '' : __("bill.types.$bill->type"),
            $bill->currency,
            $hide ? '' : $bill->created_at->format('Y-m-d'),
            $hide ? '' : $bill->company->rfc,
            $hide ? '' : $bill->company->name,
            $hide ? '' : $bill->client->company->rfc,
            $hide ? '' : $bill->client->company->name,
            $bill->client->company->address,
            '',
            //$bill->client->company->regime,
            $concept->id,
            $concept->name,
            $concept->pivot->um,
            $concept->pivot->qty,
            $concept->pivot->description,
            $concept->pivot->subtotal,
            $concept->pivot->discount,
            $concept->pivot->tax,
            $concept->pivot->total,
            $hide ? '' : __("bill.cfdi_usages.$bill->cfdi_usage"),
            $bill->payment_type,
            $bill->payment_method,
            $bill->client->company->email,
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
