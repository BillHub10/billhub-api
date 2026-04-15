<?php

namespace App\Services\MicroSip;

use App\Models\MicroSip\AccountsReceivableDocument;
use Illuminate\Support\Collection;

class ComplementService
{
    /**
     * Get payment complements (CFDI payments).
     *
     * @param  string  $fromDate  Y-m-d
     * @return Collection
     */
    public function getComplements(string $fromDate): Collection
    {
        return AccountsReceivableDocument::query()
            // Only payment complements
            ->where('NATURALEZA_CONCEPTO', 'R')
            ->where('ES_CFD', 'S')

            // 🔥 Firebird-safe date filter
            ->whereRaw("FECHA >= DATE '{$fromDate}'")

            // Relationships
            ->with([
                'client.address',
                'documentLinks.salesDocument' => function ($query) {
                    $query->with([
                        'company',
                        'seller',
                        'paymentCondition',
                    ]);
                },
            ])

            // Accounting data (safe here because DOCTOS_CC always exists)
            ->withOutstandingBalance()
            ->withAppliedAmount()

            ->get();
    }
}
