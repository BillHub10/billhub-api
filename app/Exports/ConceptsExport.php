<?php

namespace App\Exports;

use App\Models\Bill;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Exception;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ConceptsExport implements FromCollection, WithMapping, WithStyles, WithMultipleSheets
{
    /**
     * Bill ID.
     *
     * @var string
     */
    protected string $billId;

    /**
     * Constructor.
     *
     * @param string $billId
     */
    public function __construct(string $billId)
    {
        $this->billId = $billId;
    }

    /**
     * Collection.
     *
     * @return Collection
     */
    public function collection(): Collection
    {
        return Bill::find($this->billId)->concepts;
    }

    /**
     * Mapping.
     *
     * @param $concept
     * @return array
     */
    public function map($concept): array
    {
        return [
            $concept->id,
            $concept->pivot->qty,
            $concept->pivot->amount,
        ];
    }

    /**
     * Apply styles to the sheet.
     *
     * @param Worksheet $sheet
     * @return void
     * @throws Exception
     */
    public function styles(Worksheet $sheet): void
    {
        $lastRow = $sheet->getHighestRow();
        $lastColumn = $sheet->getHighestColumn();

        // Add borders to all cells
        $sheet->getStyle("A1:{$lastColumn}{$lastRow}")->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['argb' => '000000'],
                ],
            ],
        ]);
    }

    /**
     * Define multiple sheets.
     *
     * @return array
     */
    public function sheets(): array
    {
        return [
            'Conceptos' => $this,
            'Solicitud' => new BillClientExport($this->billId),
        ];
    }
}
