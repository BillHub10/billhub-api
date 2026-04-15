<?php

namespace App\Support\Validation;

use Illuminate\Support\Arr;

class DocumentTypePatterns
{
    public static function patterns(string $document): array|null
    {
        return Arr::get([
            'id' => [
                '/clave\s?de\selector/iu',
                '/instituto nacional electoral/iu',
                '/credencial para votar/iu',
            ],
            'power_of_attorney' => null,
            //'power_of_attorney' => [
            //    '/poder notarial/iu',
            //    '/otorgo poder/iu',
            //    '/otorgamiento de poderes/iu',
            //    '/poder y mandato/iu',
            //    '/poder general para/iu',
            //],
            'articles_of_incorporation' => null,
            //'articles_of_incorporation' => [
            //    '/acta constitutiva/iu',
            //    '/escritura constitutiva/iu',
            //],
            'proof_of_address' => [
                '/comisi[oó]n federal de electricidad/iu',
                '/370814QI0/iu',
                '/Energ[ií]a \(kWh\)/iu',
            ],
            'bank_account_cover' => null,
            'csf' => [
                '/constancia de situaci[oó]n fiscal/iu'
            ],
            '32d' => [
                '/opini[oó]n del cumplimiento/iu'
            ],
            '32d_clarification_letter' => [
                '/aclaración/iu',
                '/documento aclaratorio/iu',
            ],
            'sat_impugnation_acknowledgment' => [
                '/acuse de recepción/iu',
            ],
            'sat_impugnation_response' => [
                '/acuse de respuesta/iu',
            ],
            'sat_payment_receipt' => null,
            'sat_payment_complement' => null,
        ], $document);
    }
}
