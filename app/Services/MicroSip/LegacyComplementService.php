<?php

namespace App\Services\MicroSip;

use Illuminate\Support\Facades\DB;

class LegacyComplementService
{
    /**
     * Fetch daily payment complements using legacy Microsip SQL.
     *
     * @param  string  $fromDate  Y-m-d
     * @return array<int, object>
     */
    public function fetch(string $fromDate): array
    {
        $sql = "
            SELECT
                J.importe_credito AS TOTAL_COBRO
            FROM doctos_cc A
            LEFT OUTER JOIN conceptos_cc B
                ON A.concepto_cc_id = B.concepto_cc_id
            LEFT OUTER JOIN CARGOS_ACREDITADOS_CC(A.docto_cc_id) C
                ON A.docto_cc_id = C.docto_cc_id
            INNER JOIN doctos_entre_sis F
                ON C.docto_cc_acr_id = F.docto_dest_id
            LEFT OUTER JOIN DOCTOS_VE G
                ON F.docto_fte_id = G.docto_ve_id
            LEFT OUTER JOIN importes_creditos_cc(A.docto_cc_id) J
                ON J.importe_credito >= 0
            WHERE
                A.naturaleza_concepto = 'R'
                AND A.es_cfd = 'S'
                AND B.nombre = 'Cobro'
                AND A.FECHA >= DATE '{$fromDate}'
        ";

        return DB::connection('microsip')->select($sql);
    }

    /**
     * Calculate total amount collected via complements (legacy logic).
     *
     * @param  string  $fromDate
     * @return float
     */
    public function total(string $fromDate): float
    {
        return collect($this->fetch($fromDate))
            ->sum(fn ($r) => (float) $r->TOTAL_COBRO);
    }
}
