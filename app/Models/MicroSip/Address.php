<?php

namespace App\Models\MicroSip;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Address extends Model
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
    protected $table = 'DIRS_CLIENTES';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'DIR_CLI_ID';

    /**
     * Cleaned address_ext_num (from NUM_EXTERIOR).
     *
     * @return Attribute
     */
    protected function addressExtNum(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => clean_utf8($this->getRawOriginal('NUM_EXTERIOR')),
        );
    }

    /**
     * Cleaned address_int_num (from NUM_INTERIOR).
     *
     * @return Attribute
     */
    protected function addressIntNum(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => clean_utf8($this->getRawOriginal('NUM_INTERIOR')),
        );
    }

    /**
     * Cleaned address_street_name (from NOMBRE_CALLE).
     *
     * @return Attribute
     */
    protected function addressStreetName(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => clean_utf8($this->getRawOriginal('NOMBRE_CALLE')),
        );
    }

    /**
     * Cleaned address_neighborhood (from CALLE).
     *
     * @return Attribute
     */
    protected function addressNeighborhood(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => clean_utf8($this->getRawOriginal('COLONIA')),
        );
    }

    /**
     * Cleaned address_street (from CALLE).
     *
     * @return Attribute
     */
    protected function addressStreet(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => clean_utf8($this->getRawOriginal('CALLE')),
        );
    }

    /**
     * Cleaned name (from NOMBRE).
     *
     * @return Attribute
     */
    protected function name(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => clean_utf8($this->getRawOriginal('CALLE')),
        );
    }

    /**
     * Cleaned CURP (from RFC_CURP).
     *
     * @return Attribute
     */
    public function curp(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => preg_match('/^[A-Z]{4}\d{6}[HM][A-Z]{5}[0-9A-Z]{2}$/', clean_rfc($this->getRawOriginal('RFC_CURP'))) ?
                mb_strtoupper(clean_rfc($this->getRawOriginal('RFC_CURP'))) :
                null
        );
    }

    /**
     * Cleaned RFC (from RFC_CURP).
     *
     * @return Attribute
     */
    public function rfc(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => preg_match('/^[A-ZÑ&]{3,4}\d{6}[A-Z0-9]{3}$/', clean_rfc($this->getRawOriginal('RFC_CURP'))) ?
                mb_strtoupper(clean_rfc($this->getRawOriginal('RFC_CURP'))) :
                null
        );
    }

    /**
     * Client.
     *
     * @return BelongsTo
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'CLIENTE_ID', 'CLIENTE_ID');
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
     * City.
     *
     * @return BelongsTo
     */
    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class, 'CIUDAD_ID', 'CIUDAD_ID');
    }

    /**
     * State.
     *
     * @return BelongsTo
     */
    public function state(): BelongsTo
    {
        return $this->belongsTo(State::class, 'ESTADO_ID', 'ESTADO_ID');
    }
}
