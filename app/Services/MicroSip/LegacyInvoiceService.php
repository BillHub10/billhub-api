<?php

namespace App\Services\MicroSip;

use Illuminate\Support\Facades\DB;

class LegacyInvoiceService
{
    /**
     * Fetch daily invoices using legacy Microsip SQL.
     *
     * @param  string  $fromDate  Y-m-d
     * @return array<int, object>
     */
    public function fetch(string $fromDate): array
    {
        $sql = "
            SELECT
                B.total_a_pagar AS TOTAL_FACTURA,
                H.saldo_cargo AS SALDO_PENDIENTE_DE_PAGO
            FROM doctos_ve A
            LEFT OUTER JOIN calc_totales_docto_ve(A.docto_ve_id, 'S') B
                ON B.importe_neto = A.importe_neto
            LEFT OUTER JOIN doctos_entre_sis F
                ON A.docto_ve_id = F.DOCTO_FTE_ID
                AND F.clave_sis_dest = 'CC'
                AND F.tipo_docto = 'C'
            LEFT OUTER JOIN DOCTOS_CC G
                ON F.docto_dest_id = G.docto_cc_id
            LEFT OUTER JOIN saldo_cargo_cc_s(
                G.docto_cc_id,
                CURRENT_DATE,
                0,
                'N',
                NULL
            ) H
                ON H.saldo_cargo IS NOT NULL
            WHERE
                A.tipo_docto = 'F'
                AND A.FECHA_HORA_CREACION >= '{$fromDate} 00:00:00'
        ";

        return DB::connection('microsip')->select($sql);
    }

    /**
     * Calculate credit vs immediate totals (legacy logic).
     *
     * @param  string  $fromDate
     * @return array{credit: float, immediate: float}
     */
    public function totals(string $fromDate): array
    {
        $rows = collect($this->fetch($fromDate));

        $immediate = $rows
            ->filter(fn ($r) => (float) $r->SALDO_PENDIENTE_DE_PAGO === 0.0)
            ->sum(fn ($r) => (float) $r->TOTAL_FACTURA);

        $credit = $rows
            ->filter(fn ($r) => (float) $r->SALDO_PENDIENTE_DE_PAGO > 0.0)
            ->sum(fn ($r) => (float) $r->TOTAL_FACTURA);

        return [
            'credit' => (float) $credit,
            'immediate' => (float) $immediate,
        ];
    }
}
