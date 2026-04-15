<?php

namespace App\Services\MicroSip;

use App\Models\MicroSip\SalesDocument;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class InvoiceService
{
    /**
     * Get invoices (sales documents).
     *
     * @param  string  $fromDate  Y-m-d
     * @return Collection
     */
    public function getInvoices(string $fromDate)
    {
        return SalesDocument::query()
            ->bills()
            ->where('FECHA_HORA_CREACION', '>=', "{$fromDate} 00:00:00")
            ->with('paymentCondition')
            ->get([
                'DOCTO_VE_ID',
                'IMPORTE_NETO',
                'COND_PAGO_ID',
            ]);
    }
}
