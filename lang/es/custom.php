<?php

return [

    'company' => [
        'reasons' => [
            '32d_positive_1m'        => 'Opinión positiva no mayor a 1 mes',
            '32d_positive_6m'        => 'Opinión positiva entre 2 y 6 meses',
            '32d_positive_7m'        => 'Opinión positiva mayor a 6 meses',
            '32d_negative_due_3m'    => 'Opinión negativa con adeudos de hasta 3 meses',
            '32d_negative_due_6m'    => 'Opinión negativa con adeudos entre 4 y 6 meses',
            '32d_negative_7m'        => 'Opinión negativa con adeudos mayores a 6 meses',
            'approved'               => 'Los documentos han sido aprobados',
            'created'                => 'El cliente ha sido creado',
            'article_69'             => 'Lista negra (Artículo 69). :status.',
            'article_69b'            => 'Lista negra (Artículo 69-B). :status.',
            'removed_from_blacklist' => 'Removido de la lista negra',
        ],
    ],

    'billing' => [
        'error' => [
            'amount'  => 'Por un error en el monto al realizar la factura.',
            'cfdi'    => 'Por error en CFDI.',
        ],
        'wrong' => [
            'company' => 'Por error en la empresa (el facturador la hizo en la empresa equivocada).',
        ],
    ],

    'sat' => [
        'article_69' => [
            'statuses' => [
                'enforceable' => 'Exigible',
                'finalized' => 'Firme',
                'sentenced' => 'Sentencia',
                'unlocatable' => 'No localizado',
            ],
        ],
        'article_69b' => [
            'statuses' => [
                'alleged' => 'Presunto',
                'cleared' => 'Desvirtuado',
                'definitive' => 'Definitivo',
                'favorable_sentence' => 'Sentencia favorable',
            ],
        ],
    ],

    'documents' => [
        'id' => 'ID',
        'power_of_attorney' => 'Poder notarial',
        'articles_of_incorporation' => 'Acta constitutiva',
        'proof_of_address' => 'Comprobante de domicilio',
        'bank_account_cover' => 'Carátula bancaria',
        'csf' => 'Constancia de situación fiscal',
        '32d' => 'Opinión de cumplimiento (32D)',
        '32d_clarification_letter' => 'Aclaración 32D', //
        'sat_impugnation_acknowledgment' => 'Acuse de recibo de impugnación SAT',
        'sat_impugnation_response' => 'Respuesta de impugnación SAT',
        'sat_payment_receipt' => 'Recibo de pago SAT', //
        'sat_payment_complement' => 'Complemento de pago SAT', //
        //
        'sat_fine_payment' => 'Pago de Multa',
        'sat_fine_acknowledgment' => 'Acuse de multa',
        'sat_tax_payment' => 'Pago de impuestos',
    ],

    'document_requests' => [
        'descriptions' => [
            'created' => 'Carga inicial',
        ],
    ],

    'exports' => [
        'company-status-log' => [
            'filename' => 'reporte.xlsx',
            'headings' => [
                'rfc' => 'RFC',
                'name' => 'Razón social',
                'status' => 'Estátus',
                'blacklist' => 'Lista',
                'blacklist_status' => 'Estátus en lista negra',
                'reason' => 'Motivo',
                'causer' => 'Actualizado por',
                'created_at' => 'Fecha y hora',
            ],

            'statuses' => [
                'pending' => 'Prospecto',
                'approved' => 'Aprobado',
                'rejected' => 'Rechazado',
            ],

            'reasons' => [
                'created'  => 'Creado',
                'migrated' => 'Migrado',
            ],

            'blacklists' => [
                'article_69' => 'Artículo 69',
                'article_69b' => 'Artículo 69-B',
            ],

            'blacklists-statuses' => [
                'alleged' => 'Presunto',
                'cleared' => 'Desvirtuado',
                'definitive' => 'Definitivo',
                'enforceable' => 'Exigible',
                'favorable-sentence' => 'Sentencia favorable',
                'finalized' => 'Finalizado',
                'sentenced' => 'Sentencia',
                'unlocatable' => 'No localizable',
            ],
        ],
    ],

];
