<?php

namespace App\Models\MicroSip;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class State extends Model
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
    protected $table = 'ESTADOS';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'ESTADO_ID';

    /**
     * Name.
     *
     * @return Attribute
     */
    public function name(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => mb_strtoupper($this->NOMBRE),
        );
    }

    /**
     * Country.
     *
     * @return BelongsTo
     */
    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'PAIS_ID', 'PAIS_ID');
    }

    /**
     * Cities.
     *
     * @return HasMany
     */
    public function cities(): HasMany
    {
        return $this->hasMany(City::class, 'CIUDAD_ID', 'CIUDAD_ID');
    }
}
