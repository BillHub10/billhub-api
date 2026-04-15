<?php

namespace App\Models\MicroSip;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Item extends Model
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
    protected $table = 'ARTICULOS';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'ARTICULO_ID';

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * Name.
     *
     * @return Attribute
     */
    public function name(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => clean_utf8($this->NOMBRE),
        );
    }

    /**
     * Get the additional data (for SAT code) associated with the item.
     *
     * @return HasOne
     */
    public function additionalData(): HasOne
    {
        return $this->hasOne(AdditionalData::class, 'ELEM_ID', 'ARTICULO_ID');
    }

    /**
     * Get the keys associated with the item.
     *
     * @return HasMany
     */
    public function keys(): HasMany
    {
        return $this->hasMany(ItemKey::class, 'ARTICULO_ID', 'ARTICULO_ID');
    }

    /**
     * Get the line associated with the item.
     *
     * @return BelongsTo
     */
    public function line(): BelongsTo
    {
        return $this->belongsTo(ItemLine::class, 'LINEA_ARTICULO_ID', 'LINEA_ARTICULO_ID');
    }

    /**
     * Get the main key for the item.
     *
     * @return HasOne
     */
    public function mainKey(): HasOne
    {
        return $this->hasOne(ItemKey::class, 'ARTICULO_ID', 'ARTICULO_ID')
            ->where('ROL_CLAVE_ART_ID', 17);
    }

    /**
     * Get the SAT key for the item from additional data.
     *
     * @return HasOne
     */
    public function satKey(): HasOne
    {
        return $this->hasOne(AdditionalData::class, 'ELEM_ID', 'ARTICULO_ID')
            ->where('NOM_TABLA', 'ARTICULOS');
    }
}

