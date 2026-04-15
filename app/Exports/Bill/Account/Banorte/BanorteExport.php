<?php

namespace App\Exports\Bill\Account\Banorte;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class BanorteExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping, WithStyles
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
            __('bill.exports.accounts.headings.banorte.name_id'),
            __('bill.exports.accounts.headings.banorte.account_number_id'),
            __('bill.exports.accounts.headings.banorte.name'),
            __('bill.exports.accounts.headings.banorte.bank_id'),
            __('bill.exports.accounts.headings.banorte.account_number'),
            __('bill.exports.accounts.headings.banorte.account_number_ns'),
            __('bill.exports.accounts.headings.banorte.bank_name'),
            __('bill.exports.accounts.headings.banorte.account_number_internal'),
            __('bill.exports.accounts.headings.banorte.amount'),
            __('bill.exports.accounts.headings.banorte.capital'),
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
            '',
            $row['return']->to_external_account_name,
            $row['return']->bank?->id,
            $row['return']->to_external_account_id,
            $row['return']->to_external_account_id,
            $row['return']->bank?->name,
            $row['return']->to_external_account_id,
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
