<?php

namespace App\Models\MicroSip;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Country extends Model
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
    protected $table = 'PAISES';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'PAIS_ID';

    /**
     * States.
     *
     * @return HasMany
     */
    public function states(): HasMany
    {
        return $this->hasMany(State::class, 'ESTADO_ID', 'ESTADO_ID');
    }
}
