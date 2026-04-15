<?php

namespace App\Models\MicroSip;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PaymentCondition extends Model
{
    use HasFactory;

    /**
     * The connection name for the model.
     *
     * @var string|null
     */
    protected $connection = 'microsip';

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'CONDICIONES_PAGO';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'COND_PAGO_ID';

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = false;
}
