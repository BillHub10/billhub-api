<?php

namespace App\Exports;

use App\Http\Requests\API\V1\Transaction\GetRequest;
use App\Models\Transaction;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Exception;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Maatwebsite\Excel\Events\AfterSheet;

class FolioExport implements FromCollection, WithEvents, WithStyles
{
    protected GetRequest $request;
    protected Transaction $transaction;

    public function __construct(GetRequest $request)
    {
        $this->request = $request;
        $this->transaction = Transaction::findOrFail($request['id']);
    }

    public function collection(): Collection
    {
        $t = $this->transaction;

        return collect([
            ['ASESOR', $t->advisor ?? ''],
            ['FECHA', $t->created_at->format('d/m/Y')],
            ['ENVIO', $t->shipping_method ?? ''],
            ['PR', $t->pr ?? ''],
            ['EMAIL', $t->email ?? ''],
            ['CLIENTE', $t->client_name ?? ''],
            ['CONTACTO', $t->contact_name ?? ''],
            ['HORARIO', $t->schedule ?? ''],
            ['TELEFONO', $t->phone ?? ''],
            ['DETALLE DE ENTREGA', $t->delivery_detail ?? ''],
            ['', ''],
            ['P.1', $t->p1 ?? ''],
            ['P.2', $t->p2 ?? ''],
            ['P.3', $t->p3 ?? ''],
            ['P.4', $t->p4 ?? ''],
            ['P.5', $t->p5 ?? ''],
            ['P.6', $t->p6 ?? ''],
            ['P.7', $t->p7 ?? ''],
            ['P.8', $t->p8 ?? ''],
            ['P.9', $t->p9 ?? ''],
            ['P.10', $t->p10 ?? ''],
            ['DENOMINACIÓN', $t->denomination ?? ''],

            [now()->format('H:i'), ''],
        ]);
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                $sheet->getColumnDimension('A')->setAutoSize(false)->setWidth(9.00);
                $sheet->getColumnDimension('B')->setAutoSize(false)->setWidth(39.17);

                for ($i = 1; $i <= 23; $i++) {
                    $sheet->getRowDimension($i)->setRowHeight(11.00);
                }

                $sheet->getRowDimension(5)->setRowHeight(22.00);
                $sheet->getRowDimension(7)->setRowHeight(22.00);
                $sheet->getRowDimension(10)->setRowHeight(90.00);
                $sheet->getRowDimension(11)->setRowHeight(22.00);

                $sheet->mergeCells('B22:B23');

                $pageSetup = $sheet->getPageSetup();

                $pageSetup->setHorizontalCentered(true);

                $pageSetup->setOrientation(PageSetup::ORIENTATION_PORTRAIT);

                $pageSetup->setPaperSize(PageSetup::PAPERSIZE_DL_ENVELOPE);

                $pageSetup->setFitToWidth(0);
                $pageSetup->setFitToHeight(0);

                $sheet->getPageMargins()->setHeader(0);
                $sheet->getPageMargins()->setTop(0.866141732283465);
                $sheet->getPageMargins()->setBottom(2.36220472440945);
                $sheet->getPageMargins()->setLeft(0.196850393700787);
                $sheet->getPageMargins()->setRight(0.196850393700787);
                $sheet->getPageMargins()->setFooter(1.96850393700787);

                // Headers
                $sheet->getHeaderFooter()->setOddHeader('&C&"Calibri,Regular"&14RECIBO');

                // Footer
                $footerLeft = '&L&"Calibri,Regular"&14      RECIBIÓ' . PHP_EOL . '&"Calibri,Regular"&8       (NOMBRE Y FIRMA)';
                $footerRight = '&R&"Calibri,Regular"&14ENTREGÓ      ' . PHP_EOL . '&"Calibri,Regular"&8(NOMBRE Y FIRMA)       ';

                $sheet->getHeaderFooter()->setOddFooter($footerLeft . $footerRight);
            },
        ];
    }

    /**
     * @param Worksheet $sheet
     * @return array
     * @throws Exception
     */
    public function styles(Worksheet $sheet): array
    {
        $sheet->getStyle('B4')->applyFromArray([
            'font' => ['bold' => true],
        ]);

        $sheet->getStyle('A1:B23')->applyFromArray([
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
                'wrapText'   => true,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '000000'],
                ],
            ],
            'font' => [
                'name' => 'Calibri',
                'size' => 8,
            ],
        ]);

        $sheet->getStyle('A22')->applyFromArray([
            'font' => [
                'size' => 6.5,
            ],
        ]);

        $sheet->getStyle('A24')->applyFromArray([
            'font' => [
                'name' => 'Calibri',
                'size' => 6.5,
            ],
        ]);

        return [];
    }
}
