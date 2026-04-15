<?php

namespace App\Exports;

use App\Http\Filters\API\V1\InternalBill\InternalBillFilter;
use App\Models\InternalBill;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class InternalBillsExport implements FromCollection, ShouldAutoSize, WithColumnFormatting, WithEvents, WithHeadings, WithMapping, WithStyles
{
    /**
     * Filter.
     *
     * @var InternalBillFilter
     */
    protected InternalBillFilter $filter;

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
     * @param InternalBillFilter $filter
     */
    public function __construct(InternalBillFilter $filter)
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
            __('bill.exports.internal-bills.headings.type'),
            __('bill.exports.internal-bills.headings.date'),
            __('bill.exports.internal-bills.headings.issuer_rfc'),
            __('bill.exports.internal-bills.headings.issuer_name'),
            __('bill.exports.internal-bills.headings.receiver_rfc'),
            __('bill.exports.internal-bills.headings.receiver_name'),
            __('bill.exports.internal-bills.headings.address'),
            __('bill.exports.internal-bills.headings.regime'),
            __('bill.exports.internal-bills.headings.total'),
            __('bill.exports.internal-bills.headings.internal_id'),
            __('bill.exports.internal-bills.headings.email'),
        ];
    }

    /**
     * Collection.
     *
     * @return Collection
     */
    public function collection(): Collection
    {
        return InternalBill::filter($this->filter)->with([])->get();
    }

    /**
     * Mapping.
     *
     * @param $row
     * @return array
     */
    public function map($row): array
    {
        return [
            __("bill.internal-bills.types.$row->type"),
            $row->created_at->format('d/m/Y'),
            $row->issuer?->rfc,
            $row->issuer?->name,
            $row->receiver?->rfc,
            $row->receiver?->name,
            '',
            '',
            $row->amount,
            $row->internal_id,
            '',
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

    /**
     * Column formatting.
     *
     * @return array
     */
    public function columnFormats(): array
    {
        return [
            'J' => NumberFormat::FORMAT_CURRENCY_USD,
        ];
    }
}
