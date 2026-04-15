<?php

return [

    'types' => [
        'credit' => 'CREDITO',
        'full' => 'CONTADO',
        'provisional' => 'PROVISIONAL',
    ],

    'files' => [
        'export' => [
            'single' => 'factura_:internal_id.xlsx',
            'all' => 'facturas_:date.xlsx',
            'returns' => 'devoluciones_:bank:date.xlsx',
            'accounts' => 'altas_:bank_:date.xlsx',
        ],
    ],

    'exports' => [

        'accounts' => [

            'titles' => [

                'santander' => [
                    'internal' => 'Cuentas internas',
                    'external' => 'Cuentas externas',
                ],

            ],

            'headings' => [

                'banorte' => [
                    'name_id' => 'ID/NOMBRE',
                    'account_number_id' => 'ID/CUENTA-CLABE',
                    'name' => 'NOMBRE',
                    'bank_id' => 'BANCO',
                    'account_number' => 'CLABE',
                    'account_number_ns' => 'CLABE SIN ESPACIOS',
                    'bank_name' => 'BANCO',
                    'account_number_internal' => 'CUENTA/BANORTE',
                    'amount' => 'IMPORTE',
                    'capital' => 'MAYUSCULAS SIN ACENTOS/PUNTOS/Ñ',
                ],

                'banregio' => [
                    'account_number' => 'Cuenta',
                    'bank_id' => 'NumBanco',
                    'bank_name' => 'NomBanco',
                    'description' => 'Descri',
                    'rfc' => 'RFC',
                    'email' => 'Correo',
                ],

                'generic' => [
                    'account_number' => 'Cuenta',
                    'bank_id' => 'NumBanco',
                    'bank_name' => 'NomBanco',
                    'description' => 'Descri',
                    'rfc' => 'RFC',
                    'email' => 'Correo',
                ],

                'santander' => [
                    'internal' => [
                        'account_type' => 'TIPO CUENTA',
                        'account_number' => 'NÚM CUENTA',
                        'name' => 'TITULAR',
                    ],

                    'external' => [
                        'account_type' => 'TIPO CUENTA',
                        'account_number' => 'NUM CUENTA',
                        'name' => 'TITULAR',
                        'bank_id' => 'CLAVE_BANCO',
                        'bank_city' => 'PLAZA_BANXICO',
                        'bank_branch' => 'SUCURSAL',
                        'beneficiary_lastname' => 'BENEF_APP_PATERNO',
                        'beneficiary_maternal_lastname' => 'BENEF_APP_MATERNO',
                        'beneficiary_name' => 'BENEF_NOMBRE',
                        'beneficiary_address' => 'BENEF_DIRECCION',
                        'beneficiary_city' => 'BENEF_CIUDAD',
                    ],
                ],

            ],
        ],

        'bills' => [
            'headings' => [
                'id' => 'ID Solicitud',
                'type' => 'Tipo',
                'payment_condition' => 'Condicion de Pago',
                'currency' => 'Moneda',
                'issue_date' => 'Fecha Emision',
                'issuer_rfc' => 'RFC Emisor',
                'issuer_name' => 'Nombre Emisor',
                'receiver_rfc' => 'RFC Receptor',
                'receiver_name' => 'Nombre Receptor',
                'address' => 'Direccion Fiscal',
                'regime' => 'Regimen Fiscal',
                'concept_id' => 'Clave SAT',
                'concept' => 'Concepto',
                'unit' => 'Unidad de medida',
                'qty' => 'Unidades',
                'notes' => 'Notas',
                'subtotal' => 'SubTotal',
                'discount' => 'Descuento',
                'vat' => 'IVA 16%',
                'total' => 'Total',
                'cfdi_usage' => 'Uso del CFDI',
                'payment_method' => 'FormaDePago',
                'payment_way' => 'Metodo de Pago',
                'email' => 'Correo electronico',
            ],
        ],

        'internal-bills' => [
            'headings' => [
                'type' => 'Tipo',
                'internal_id' => 'ID Interno',
                'date' => 'Fecha Emisión',
                'issuer_rfc' => 'RFC Emisor',
                'issuer_name' => 'Nombre Emisor',
                'receiver_rfc' => 'RFC Receptor',
                'receiver_name' => 'Nombre Receptor',
                'address' => 'Dirección Fiscal',
                'regime' => 'Régimen Fiscal',
                'total' => 'Total',
                'email' => 'Correo electrónico',
            ],
        ],

        'returns' => [

            'titles' => [

                'santander' => [
                    'internal' => 'Cuentas internas',
                    'external' => 'Cuentas externas',
                    'credit_card' => 'Tarjetas de crédito',
                ],

            ],

            'headings' => [

                'afirme' => [
                    'index' => 'No.',
                    'type' => 'Tipo de Registro',
                    'sequence' => 'Número de Secuencia',
                    'code' => 'Código de Operación',
                    'bank_name' => 'Banco Receptor',
                    'amount' => 'Importe de la Operación',
                    'account_type' => 'Tipo de Cuenta del Receptor',
                    'account_number' => 'Número de Cuenta del Receptor',
                    'name' => 'Nombre del Receptor',
                    'rfc' => 'RFC o CURP del Receptor',
                    'vat' => 'Importe IVA de la Operación',
                    'reference' => 'Referencia Numerica del Ordenante',
                    'concept' => 'Referencia Leyenda del Ordenante',
                ],

                'cash' => [
                    'no' => 'ASESOR',
                    'date' => 'FECHA',
                    'address' => 'ENVIO',
                    'promoter' => 'PROMOTOR',
                    'email' => 'EMAIL',
                    'client' => 'CLIENTE',
                    'recipient' => 'CONTACTO',
                    'schedule' => 'HORARIO',
                    'mobile' => 'TELEFONO',
                    'branch' => 'ENTREGA',
                    'p1' => 'P.1',
                    'p2' => 'P.2',
                    'p3' => 'P.3',
                ],

                'generic' => [
                    'id' => 'ID Solicitud',
                    'issue_date' => 'Fecha de emisión',
                    'receiver_rfc' => 'RFC receptor',
                    'name' => 'Nombre',
                    'type' => 'Tipo de devolución',
                    'amount' => 'Monto',
                    'bank_name' => 'Banco',
                    'transfer_type' => 'Tipo de transferencia',
                    'account_number' => 'Número de cuenta',
                ],

                'santander' => [
                    'credit_card' => [
                        'from_account_id' => 'CUENTA DE CARGO',
                        'to_account_id' => 'CUENTA DE ABONO',
                        'amount' => 'IMPORTE',
                        'concept' => 'CONCEPTO',
                        'date' => 'FECHA DE APLICACIÓN',
                    ],

                    'internal' => [
                        'from_account_id' => 'CUENTA DE CARGO',
                        'to_account_id' => 'CUENTA DE ABONO',
                        'amount' => 'IMPORTE',
                        'concept' => 'CONCEPTO',
                        'date' => 'FECHA DE APLICACIÓN',
                        'status' => 'ESTADO DE CUENTA FISCAL',
                        'rfc' => 'RFC',
                        'vat' => 'IVA',
                        'email' => 'EMAIL BENEFICIARIO',
                    ],

                    'external' => [
                        'from_account_id' => 'CUENTA DE CARGO',
                        'to_account_id' => 'CUENTA DE ABONO',
                        'bank_name' => 'BANCO RECEPTOR',
                        'name' => 'BENEFICIARIO',
                        'branch' => 'SUCURSAL',
                        'amount' => 'IMPORTE',
                        'bank_city' => 'PLAZA BANXICO',
                        'concept' => 'CONCEPTO',
                        'status' => 'ESTADO DE CUENTA FISCAL',
                        'rfc' => 'RFC',
                        'vat' => 'IVA',
                        'reference' => 'REFERENCIA ORDENANTE',
                        'form' => 'FORMA DE APLICACIÓN',
                        'date' => 'FECHA DE APLICACIÓN',
                        'email' => 'EMAIL BENEFICIARIO',
                    ],
                ],

            ],
        ],
    ],

    'internal-bills' => [
        'types' => [
            'single' => 'Individual',
            'package' => 'Paquete de valores',
        ],
    ],

    'returns' => [
        'types' => [
            'transfer' => 'Transferencia',
        ],
        'transfer' => [
            'types' => [
                'amex' => 'AMEX',
                'clabe' => 'CLABE',
                'debit_card' => 'Tarjeta de débito',
            ],
        ],
    ],

    'cfdi_usages' => [
        'G01' => 'G01 - Adquisición de mercancías',
        'G02' => 'G02 - Devoluciones, descuentos o bonificaciones',
        'G03' => 'G03 - Gastos en general',
        'I01' => 'I01 - Construcciones',
        'I02' => 'I02 - Mobiliario y equipo de oficina para inversiones',
        'I03' => 'I03 - Equipo de transporte',
        'I04' => 'I04 - Equipo de cómputo y accesorios',
        'I05' => 'I05 - Dados, troqueles, moldes, matrices y herramental',
        'I06' => 'I06 - Comunicaciones telefónicas',
        'I07' => 'I07 - Comunicaciones satelitales',
        'I08' => 'I08 - Otra maquinaria y equipo',
        'D01' => 'D01 - Honorarios médicos, dentales y hospitalarios',
        'D02' => 'D02 - Gastos médicos por incapacidad o discapacidad',
        'D03' => 'D03 - Gastos funerales',
        'D04' => 'D04 - Donativos',
        'D05' => 'D05 - Intereses reales pagados por créditos hipotecarios',
        'D06' => 'D06 - Aportaciones voluntarias al SAR',
        'D07' => 'D07 - Primas de seguros de gastos médicos',
        'D08' => 'D08 - Gastos de transportación escolar obligatoria',
        'D09' => 'D09 - Depósitos en cuentas para el ahorro, primas de pensiones',
        'D10' => 'D10 - Pagos por servicios educativos (colegiaturas)',
        'S01' => 'S01 - Sin efectos fiscales',
        'CP01' => 'CP01 - Pagos',
        'CN01' => 'CN01 - Nómina',
    ],
];
