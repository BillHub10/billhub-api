<?php

namespace App\Enums;

enum InternalBillRequestCancellationReason: string
{
    case ACCOUNTING_ERROR = 'accounting_error';
    case BALANCE_NOT_REFLECTED = 'balance_not_reflected';
    case REQUEST_ERROR = 'request_error';
}
