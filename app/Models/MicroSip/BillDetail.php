<?php

namespace App\Models\MicroSip;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BillDetail extends Model
{
    protected $connection = 'microsip';
    protected $table = 'DOCTOS_VE_DET';
    protected $primaryKey = 'DOCTO_VE_DET_ID';
    public $timestamps = false;

    /**
     * Bill.
     *
     * @return BelongsTo
     */
    public function bill(): BelongsTo
    {
        return $this->belongsTo(Bill::class, 'DOCTO_VE_ID', 'DOCTO_VE_ID');
    }

    /**
     * Item (article).
     *
     * @return BelongsTo
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'ARTICULO_ID', 'ARTICULO_ID');
    }
}
