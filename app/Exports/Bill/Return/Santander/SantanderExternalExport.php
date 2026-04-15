<?php

namespace App\Exports\Bill\Return\Santander;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SantanderExternalExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping, WithStyles, WithTitle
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
        return __('bill.exports.returns.titles.santander.external');
    }

    /**
     * Headings.
     *
     * @return array
     */
    public function headings(): array
    {
        return [
            __('bill.exports.returns.headings.santander.external.from_account_id'),
            __('bill.exports.returns.headings.santander.external.to_account_id'),
            __('bill.exports.returns.headings.santander.external.bank_name'),
            __('bill.exports.returns.headings.santander.external.name'),
            __('bill.exports.returns.headings.santander.external.branch'),
            __('bill.exports.returns.headings.santander.external.amount'),
            __('bill.exports.returns.headings.santander.external.bank_city'),
            __('bill.exports.returns.headings.santander.external.concept'),
            __('bill.exports.returns.headings.santander.external.status'),
            __('bill.exports.returns.headings.santander.external.rfc'),
            __('bill.exports.returns.headings.santander.external.vat'),
            __('bill.exports.returns.headings.santander.external.reference'),
            __('bill.exports.returns.headings.santander.external.form'),
            __('bill.exports.returns.headings.santander.external.date'),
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
            $row['return']->to_external_account_id,
            $row['return']->bank?->name,
            $row['return']->to_external_account_name,
            '',
            $row['return']->amount,
            '',
            '',
            '',
            $row['bill']->company?->rfc,
            $row['return']->amount - ($row['return']->amount / 1.16),
            $row['return']->reference,
            '',
            $row['return']->created_at->format('Y-m-d'),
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
