<?php

namespace App\Exports\Bill\Return\Afirme;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class AfirmeExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping, WithStyles
{
    /**
     * Collection.
     *
     * @var Collection
     */
    protected Collection $collection;

    /**
     * Index counter.
     *
     * @var int
     */
    protected int $index;

    /**
     * Constructor.
     *
     * @param Collection $collection
     */
    public function __construct(Collection $collection)
    {
        $this->collection = $collection;
        $this->index = 1;
    }

    /**
     * Headings.
     *
     * @return array
     */
    public function headings(): array
    {
        return [
            __('bill.exports.returns.headings.afirme.index'),
            __('bill.exports.returns.headings.afirme.type'),
            __('bill.exports.returns.headings.afirme.sequence'),
            __('bill.exports.returns.headings.afirme.code'),
            __('bill.exports.returns.headings.afirme.bank_name'),
            __('bill.exports.returns.headings.afirme.amount'),
            __('bill.exports.returns.headings.afirme.account_type'),
            __('bill.exports.returns.headings.afirme.account_number'),
            __('bill.exports.returns.headings.afirme.name'),
            __('bill.exports.returns.headings.afirme.rfc'),
            __('bill.exports.returns.headings.afirme.vat'),
            __('bill.exports.returns.headings.afirme.reference'),
            __('bill.exports.returns.headings.afirme.concept'),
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
            $this->index++, // Index
            '', // Type
            '', // Sequence
            '', // Code
            $row['return']->bank?->name,
            $row['return']->amount,
            '', // Account type
            $row['return']->to_external_account_id,
            $row['return']->to_external_account_name,
            $row['bill']->company?->rfc,
            $row['return']->amount - ($row['return']->amount / 1.16),
            $row['return']->reference,
            '', // Concept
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
