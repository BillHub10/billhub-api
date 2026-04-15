<?php

namespace App\Exports\Bill\Account\Banregio;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class BanregioExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping, WithStyles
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
            __('bill.exports.accounts.headings.banregio.account_number'),
            __('bill.exports.accounts.headings.banregio.bank_id'),
            __('bill.exports.accounts.headings.banregio.bank_name'),
            __('bill.exports.accounts.headings.banregio.description'),
            __('bill.exports.accounts.headings.banregio.rfc'),
            __('bill.exports.accounts.headings.banregio.email'),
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
            $row['return']->to_external_account_id,
            $row['return']->bank?->id,
            $row['return']->bank?->name,
            $row['return']->to_external_account_name,
            $row['bill']->company?->rfc,
            $row['bill']->company?->email,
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
