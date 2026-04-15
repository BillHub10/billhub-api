<?php

namespace App\Exports\Bill\Account\Santander;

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
        return __('bill.exports.accounts.titles.santander.external');
    }

    /**
     * Headings.
     *
     * @return array
     */
    public function headings(): array
    {
        return [
            __('bill.exports.accounts.headings.santander.external.account_type'),
            __('bill.exports.accounts.headings.santander.external.account_number'),
            __('bill.exports.accounts.headings.santander.external.name'),
            __('bill.exports.accounts.headings.santander.external.bank_id'),
            __('bill.exports.accounts.headings.santander.external.bank_city'),
            __('bill.exports.accounts.headings.santander.external.bank_branch'),
            __('bill.exports.accounts.headings.santander.external.beneficiary_lastname'),
            __('bill.exports.accounts.headings.santander.external.beneficiary_maternal_lastname'),
            __('bill.exports.accounts.headings.santander.external.beneficiary_name'),
            __('bill.exports.accounts.headings.santander.external.beneficiary_address'),
            __('bill.exports.accounts.headings.santander.external.beneficiary_city'),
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
            '',
            $row['return']->bank?->id,
            '',
            '',
            '', //
            '',
            '',
            $row['return']->to_external_account_name,
            '',
            '', //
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
