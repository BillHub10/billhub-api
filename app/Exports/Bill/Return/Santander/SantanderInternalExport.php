<?php

namespace App\Exports\Bill\Return\Santander;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SantanderInternalExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping, WithStyles, WithTitle
{
    /**
     * Collection.
     *
     * @var Collection
     */
    protected Collection $collection;

    /**
     * Constructor.
     *
     * @param Collection $collection
     */
    public function __construct(Collection $collection)
    {
        $this->collection = $collection;
    }

    /**
     * Title.
     *
     * @return string
     */
    public function title(): string
    {
        return __('bill.exports.returns.titles.santander.internal');
    }

    /**
     * Headings.
     *
     * @return array
     */
    public function headings(): array
    {
        return [
            __('bill.exports.returns.headings.santander.internal.from_account_id'),
            __('bill.exports.returns.headings.santander.internal.to_account_id'),
            __('bill.exports.returns.headings.santander.external.amount'),
            __('bill.exports.returns.headings.santander.external.concept'),
            __('bill.exports.returns.headings.santander.external.date'),
            __('bill.exports.returns.headings.santander.external.status'),
            __('bill.exports.returns.headings.santander.external.rfc'),
            __('bill.exports.returns.headings.santander.external.vat'),
            __('bill.exports.returns.headings.santander.external.email'),
        ];
    }

    /**
     * Collection.
     *
     * @return Collection
     */
    public function collection(): Collection
    {
        return $this->collection;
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
            '',
            substr($row['return']->to_external_account_id, 6, 11),
            $row['return']->amount,
            '',
            $row['return']->created_at->format('Y-m-d'),
            '',
            $row['bill']->company?->rfc,
            $row['return']->amount - ($row['return']->amount / 1.16),
            '',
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
