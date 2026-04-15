<?php

namespace App\Exports;

use App\Models\Bill;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Exception;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Second sheet for invoice request.
 */
class BillClientExport implements WithStyles, WithMapping
{
    /**
     * Bill.
     *
     * @var
     */
    protected $bill;

    /**
     * Constructor to load the bill.
     */
    public function __construct(string $billId)
    {
        $this->bill = Bill::find($billId);
    }

    /**
     * Apply styles to the second sheet.
     *
     * @param Worksheet $sheet
     * @return void
     * @throws Exception
     */
    public function styles(Worksheet $sheet): void
    {
        // Set width for all columns (from A to Z, adjust as needed)
        foreach (range('A', 'Z') as $col) {
            $sheet->getColumnDimension($col)->setWidth(10);
        }

        // Merge cells B1 to J1
        $sheet->mergeCells('B1:J1');

        // Style the merged cell
        $sheet->getStyle('B1:J1')->applyFromArray([
            'font' => [
                'name' => 'Calibri',
                'size' => 20,
                'bold' => true,
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => [
                    'argb' => 'FFE699',
                ],
            ],
            'borders' => [
                'outline' => [
                    'borderStyle' => Border::BORDER_MEDIUM,
                    'color' => ['argb' => '000000'],
                ],
            ],
        ]);

        $sheet->setCellValue('B1', 'SOLICITUD DE FACTURA');

        $sheet->mergeCells('A3:C3');

        $sheet->getStyle('A3:C3')->applyFromArray([
            'font' => [
                'name' => 'Calibri',
                'size' => 11,
                'bold' => true,
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_LEFT,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => [
                    'argb' => 'FFE699',
                ],
            ],
            'borders' => [
                'outline' => [
                    'borderStyle' => Border::BORDER_MEDIUM,
                    'color' => ['argb' => '000000'],
                ],
            ],
        ]);

        // Set text for "EMPRESA QUE EMITE LA FACTURA:"
        $sheet->setCellValue('A3', 'EMPRESA QUE EMITE LA FACTURA:');

        // Fill company name in D3:I3
        $sheet->mergeCells('D3:I3');
        $sheet->setCellValue('D3', $this->bill->company->name ?? 'N/A');
        $sheet->getStyle('D3:I3')->applyFromArray([
            'font' => [
                'name' => 'Calibri',
                'size' => 12,
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'outline' => [
                    'borderStyle' => Border::BORDER_MEDIUM,
                    'color' => ['argb' => '000000'],
                ],
            ],
        ]);

        // Add "FECHA:" in K3
        $sheet->setCellValue('K3', 'FECHA:');
        $sheet->getStyle('K3')->applyFromArray([
            'font' => [
                'name' => 'Calibri',
                'size' => 11,
                'bold' => true,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => [
                    'argb' => 'FFE699',
                ],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_LEFT,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'outline' => [
                    'borderStyle' => Border::BORDER_MEDIUM,
                    'color' => ['argb' => '000000'],
                ],
            ],
        ]);

        $sheet->setCellValue('L3', $this->bill->created_at->format('d/m/y') ?? 'N/A');
        $sheet->getStyle('L3')->applyFromArray([
            'font' => [
                'name' => 'Calibri',
                'size' => 12,
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'outline' => [
                    'borderStyle' => Border::BORDER_MEDIUM,
                    'color' => ['argb' => '000000'],
                ],
            ],
        ]);

        // Add "MONEDA:" in K3
        $sheet->setCellValue('K5', 'MONEDA:');
        $sheet->getStyle('K5')->applyFromArray([
            'font' => [
                'name' => 'Calibri',
                'size' => 11,
                'bold' => true,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => [
                    'argb' => 'FFE699',
                ],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_LEFT,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'outline' => [
                    'borderStyle' => Border::BORDER_MEDIUM,
                    'color' => ['argb' => '000000'],
                ],
            ],
        ]);

        $sheet->setCellValue('L5', 'PESOS' ?? 'N/A');
        $sheet->getStyle('L5')->applyFromArray([
            'font' => [
                'name' => 'Calibri',
                'size' => 12,
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'outline' => [
                    'borderStyle' => Border::BORDER_MEDIUM,
                    'color' => ['argb' => '000000'],
                ],
            ],
        ]);

        // Client info labels (C5:D12)
        $clientLabels = [
            'RAZON SOCIAL:',
            'RFC:',
            'DIRECCION:',
            'CIUDAD:',
            'ESTADO:',
            'PAIS:',
            'CODIGO POSTAL:',
            'REGIMEN FISCAL:',
        ];

        $clientValues = [
            $this->bill->client->company->name,
            $this->bill->client->company->rfc,
            $this->bill->client->company->address_street_name,
            $this->bill->client->company->address_city,
            $this->bill->client->company->address_state,
            'MEXICO',
            $this->bill->client->company->address_zipcode,
            '',
            //$this->bill->client->company->regime,
        ];

        for ($i = 0; $i < count($clientLabels); $i++) {
            $row = $i + 5;

            // Merge cells
            $sheet->mergeCells("C{$row}:D{$row}");
            $sheet->mergeCells("E{$row}:I{$row}");

            // Add label text (bold, bordered)
            $sheet->setCellValue("C{$row}", $clientLabels[$i]);
            $sheet->getStyle("C{$row}:D{$row}")->applyFromArray([
                'font' => [
                    'name' => 'Calibri',
                    'size' => 11,
                    'bold' => true,
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => [
                        'argb' => 'FFE699',
                    ],
                ],
                'borders' => [
                    'outline' => [
                        'borderStyle' => Border::BORDER_MEDIUM,
                    ],
                    'inside' => [
                        'borderStyle' => Border::BORDER_THIN,
                    ],
                ],
                'alignment' => [
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ]);

            // Add client detail text (regular, bordered)
            $sheet->setCellValue("E{$row}", $clientValues[$i]);
            $sheet->getStyle("E{$row}:I{$row}")->applyFromArray([
                'font' => [
                    'name' => 'Calibri',
                    'size' => 12,
                    'bold' => false,
                ],
                'borders' => [
                    'outline' => [
                        'borderStyle' => Border::BORDER_MEDIUM,
                    ],
                    'inside' => [
                        'borderStyle' => Border::BORDER_THIN,
                    ],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ]);
        }

        // CFDI & Payment Method (Rows 14–15)
        $cfdiLabels = [
            'USO DE CFDI:',
            'METODO DE PAGO:'
        ];
        $cfdiValues = [
            $this->bill->cfdi_usage,
            __("bill.types.$this->bill->type"),
        ];

        for ($i = 0; $i < count($cfdiLabels); $i++) {
            $row = $i + 14;

            // Merge columns for labels and values
            $sheet->mergeCells("D{$row}:E{$row}");
            $sheet->mergeCells("F{$row}:H{$row}");

            // Add extra labels
            $sheet->setCellValue("D{$row}", $cfdiLabels[$i]);
            $sheet->getStyle("D{$row}:E{$row}")->applyFromArray([
                'font' => [
                    'name' => 'Calibri',
                    'size' => 11,
                    'bold' => true
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => [
                        'argb' => 'FFE699',
                    ],
                ],
                'borders' => [
                    'outline' => [
                        'borderStyle' => Border::BORDER_MEDIUM
                    ],
                    'inside' => [
                        'borderStyle' => Border::BORDER_THIN
                    ],
                ],
                'alignment' => [
                    'vertical' => Alignment::VERTICAL_CENTER
                ],
            ]);

            // Add extra values
            $sheet->setCellValue("F{$row}", $cfdiValues[$i]);
            $sheet->getStyle("F{$row}:H{$row}")->applyFromArray([
                'font' => [
                    'name' => 'Calibri',
                    'size' => 12,
                    'bold' => false
                ],
                'borders' => [
                    'outline' => [
                        'borderStyle' => Border::BORDER_MEDIUM
                    ],
                    'inside' => [
                        'borderStyle' => Border::BORDER_THIN
                    ],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER
                ],
            ]);
        }
    }

    /**
     * Empty map function (required by WithMapping).
     */
    public function map($row): array
    {
        return [];
    }
}
