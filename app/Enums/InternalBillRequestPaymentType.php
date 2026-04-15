<?php

namespace App\Enums;

enum InternalBillRequestPaymentType: string
{
    case ACCOUNTING_ERROR = 'accounting_error';
    case RETAINER = 'retainer';
    case RECEIVED_AMOUNT = 'received_amount';
}
