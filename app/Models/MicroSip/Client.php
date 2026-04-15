<?php

namespace App\Models\MicroSip;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Client extends Model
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
    protected $table = 'CLIENTES';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'CLIENTE_ID';

    /**
     * Newest scope.
     *
     * @param Builder $builder
     * @param string|null $modifier
     * @return void
     */
    public function scopeNewest(Builder $builder, ?string $modifier = null): void
    {
        $carbon = Carbon::now('America/Monterrey');
        $builder->where('FECHA_HORA_CREACION', $carbon->modify($modifier ?? '-31 mins'));
    }

    /**
     * Main address.
     *
     * @return HasOne
     */
    public function address(): HasOne
    {
        return $this
            ->hasOne(Address::class, 'CLIENTE_ID', 'CLIENTE_ID')
            ->where('ES_DIR_PPAL', 'S');
    }

    /**
     * Addresses.
     *
     * @return HasMany
     */
    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class, 'CLIENTE_ID', 'CLIENTE_ID');
    }

    /**
     * Bills.
     *
     * @return HasMany
     */
    public function bills(): HasMany
    {
        return $this->hasMany(Bill::class, 'CLIENTE_ID', 'CLIENTE_ID')->where('TIPO_DOCTO', 'F');
    }

    /**
     * Bills.
     *
     * @return BelongsTo
     */
    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class, 'VENDEDOR_ID', 'VENDEDOR_ID');
    }
}
