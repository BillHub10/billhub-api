<?php

return [
    'package' => [
        'name' => 'Paquete de Valores',
        'fields' => [
            'provider_id' => [
                'type' => 'select',
                'label' => 'Proveedor',
                'required' => true,
                'relation' => [
                    'model' => \App\Models\CashProvider::class,
                    'key' => 'id',
                    'display' => 'name',
                ],
                'rules' => 'required|exists:providers,id'
            ],
            'hours' => [
                'type' => 'number',
                'label' => 'Horas',
                'required' => true,
                'rules' => 'required|numeric|min:1'
            ],
            'amount' => [
                'type' => 'number',
                'label' => 'Monto',
                'required' => true,
                'rules' => 'required|numeric|min:0'
            ]
        ]
    ],

    'single' => [
        'name' => 'Factura Sencilla',
        'fields' => [
            'receiver_company_id' => [
                'type' => 'select',
                'label' => 'Empresa Receptora',
                'required' => true,
                'relation' => [
                    'model' => 'Company',
                    'key' => 'id',
                    'display' => 'business_name'
                ],
                'rules' => 'required|exists:companies,id'
            ],
            'account_id' => [
                'type' => 'select',
                'label' => 'Cuenta',
                'required' => true,
                'relation' => [
                    'model' => 'Account',
                    'key' => 'id',
                    'display' => 'account_number'
                ],
                'rules' => 'required|exists:accounts,id'
            ],
            'amount' => [
                'type' => 'number',
                'label' => 'Monto',
                'required' => true,
                'rules' => 'required|numeric|min:0'
            ]
        ]
    ]
];
