<?php

namespace App\Services\MicroSip;

use App\Models\Company;
use App\Models\DailySalesTotal;
use Carbon\Carbon;

class DailySalesTotalService
{
    /**
     * Calculate daily totals for one Microsip company.
     *
     * @param Company $company
     * @param Carbon $date
     * @return DailySalesTotal
     */
    public function calculateForCompany(Company $company, Carbon $date): DailySalesTotal
    {
        $company->enableMicrosip();

        $dateString = $date->toDateString();

        $invoiceService = app(LegacyInvoiceService::class);
        $complementService = app(LegacyComplementService::class);

        $invoiceTotals = $invoiceService->totals($dateString);
        $complementsTotal = $complementService->total($dateString);

        return DailySalesTotal::updateOrCreate(
            [
                'company_id' => $company->id,
                'date' => $dateString,
            ],
            [
                'credit_payment_total' => $invoiceTotals['credit'],
                'immediate_payment_total' => $invoiceTotals['immediate'],
                'complements_total' => $complementsTotal,
            ]
        );
    }
}
