<?php

namespace App\Exports\Bill\Return\Generic;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class GenericExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping, WithStyles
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
     * Headings.
     *
     * @return array
     */
    public function headings(): array
    {
        return [
            __('bill.exports.returns.headings.generic.name'),
            __('bill.exports.returns.headings.generic.bank_name'),
            __('bill.exports.returns.headings.generic.account_number'),
            __('bill.exports.returns.headings.generic.type'),
            __('bill.exports.returns.headings.generic.transfer_type'),
            __('bill.exports.returns.headings.generic.amount'),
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
            $row['return']->to_external_account_name,
            $row['return']->bank?->name,
            $row['return']->to_external_account_id,
            __("bill.returns.types.{$row['return']->type}"),
            $row['return']->type === 'transfer' ? __("bill.returns.transfer.types.{$row['return']->transfer_type}") : null,
            $row['return']->amount,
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
