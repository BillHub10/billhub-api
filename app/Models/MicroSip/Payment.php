<?php

namespace App\Models\MicroSip;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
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
    protected $table = 'DOCTOS_CC';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'DOCTO_CC_ID';

    /**
     * Disable timestamps.
     *
     * @var bool
     */
    public $timestamps = false;
}
