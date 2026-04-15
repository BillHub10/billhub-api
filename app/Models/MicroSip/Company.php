<?php

namespace App\Models\MicroSip;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;

class Company extends Model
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
    protected $table = 'DATOS_EMPRESA';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'DATOS_EMPRESA_ID';

    /**
     * Accessor/mutator for RFC.
     */
    public function rfc(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => strtoupper(trim($attributes['RFC'] ?? '')),
            set: fn ($value) => strtoupper(trim($value ?? ''))
        );
    }
}
