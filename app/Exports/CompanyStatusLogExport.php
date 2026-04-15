<?php

namespace App\Exports;

use App\Http\Filters\API\V1\CompanyStatusLog\CompanyStatusLogFilter;
use App\Models\CompanyStatusLog;
use Exception;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class CompanyStatusLogExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping, WithStyles
{
    /**
     * Filter
     *
     * @var CompanyStatusLogFilter
     */
    protected CompanyStatusLogFilter $filter;

    /**
     * Constructor.
     *
     * @param CompanyStatusLogFilter $filter
     */
    public function __construct(CompanyStatusLogFilter $filter)
    {
        $this->filter = $filter;
    }

    /**
     * Make.
     *
     * @param CompanyStatusLogFilter $filter
     * @return static
     */
    public static function make(CompanyStatusLogFilter $filter): static
    {
        return new static($filter);
    }

    /**
     * Headings.
     *
     * @return array
     */
    public function headings(): array
    {
        return [
            __('custom.exports.company-status-log.headings.rfc'),
            __('custom.exports.company-status-log.headings.name'),
            __('custom.exports.company-status-log.headings.status'),
            __('custom.exports.company-status-log.headings.blacklist'),
            __('custom.exports.company-status-log.headings.blacklist_status'),
            __('custom.exports.company-status-log.headings.reason'),
            __('custom.exports.company-status-log.headings.causer'),
            __('custom.exports.company-status-log.headings.created_at'),
        ];
    }

    /**
     * Collection.
     *
     * @return Collection
     */
    public function collection(): Collection
    {
        return CompanyStatusLog::with(['company', 'causer'])->filter($this->filter)->get();
    }

    /**
     * Mapping.
     *
     * @param $log
     * @return array
     */
    public function map($log): array
    {
        return [
            $log->company?->rfc,
            $log->company?->name,
            $log->status ? __("custom.exports.company-status-log.statuses.$log->status") : null,
            $log->blacklist ? __("custom.exports.company-status-log.blacklists.$log->blacklist") : null,
            $log->blacklist_status ? __("custom.exports.company-status-log.blacklists-statuses.$log->blacklist_status") : null,
            $log->reason ? __("custom.exports.company-status-log.reasons.$log->reason") : null,
            $log->causer?->name,
            $log->created_at,
        ];
    }

    /**
     * Apply styles to the sheet.
     *
     * @param Worksheet $sheet
     * @return void
     * @throws Exception
     */
    public function styles(Worksheet $sheet): array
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

        return [
            1 => [
                'font' => [
                    'bold' => true,
                ],
            ],
        ];
    }
}
