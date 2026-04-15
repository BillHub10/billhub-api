<?php

namespace App\Models\MicroSip;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItemLine extends Model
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
    protected $table = 'LINEAS_ARTICULOS';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'LINEA_ARTICULO_ID';

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * Get the item that this key belongs to.
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'ARTICULO_ID', 'ARTICULO_ID');
    }
}
