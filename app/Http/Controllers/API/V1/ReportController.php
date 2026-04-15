<?php

namespace App\Http\Controllers\API\V1;

use App\Exports\CompanyStatusLogExport;
use App\Http\Controllers\Controller;
use App\Http\Filters\API\V1\CompanyStatusLog\CompanyStatusLogFilter;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    /**
     * Get all transactions.
     *
     * @param CompanyStatusLogFilter $filter
     * @return BinaryFileResponse
     */
    public function companyStatusLogs(CompanyStatusLogFilter $filter): BinaryFileResponse
    {
        return Excel::download(CompanyStatusLogExport::make($filter), __('custom.exports.company-status-log.filename'));
    }
}
