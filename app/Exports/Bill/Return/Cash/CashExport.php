<?php

namespace App\Exports\Bill\Return\Cash;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class CashExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping, WithStyles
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
            __('bill.exports.returns.headings.cash.no'),
            __('bill.exports.returns.headings.cash.date'),
            __('bill.exports.returns.headings.cash.address'),
            __('bill.exports.returns.headings.cash.promoter'),
            __('bill.exports.returns.headings.cash.email'),
            __('bill.exports.returns.headings.cash.client'),
            __('bill.exports.returns.headings.cash.recipient'),
            __('bill.exports.returns.headings.cash.schedule'),
            __('bill.exports.returns.headings.cash.mobile'),
            __('bill.exports.returns.headings.cash.branch'),
            __('bill.exports.returns.headings.cash.p1'),
            __('bill.exports.returns.headings.cash.p2'),
            __('bill.exports.returns.headings.cash.p3'),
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
            $row['return']->created_at,
            $row['return']->delivery_address,
            $row['bill']->causer?->name,
            $row['bill']->client?->email,
            $row['bill']->client?->name,
            $row['return']->recipient,
            $row['return']->delivery_schedule,
            $row['bill']->client?->mobile,
            '',
            '',
            '',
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
