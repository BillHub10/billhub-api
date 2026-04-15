<?php


namespace App\Models\MicroSip;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Seller extends Model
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
    protected $table = 'VENDEDORES';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'VENDEDOR_ID';

    /**
     * Cleaned code (from NOMBRE).
     *
     * @return Attribute
     */
    protected function code(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => clean_utf8($this->getRawOriginal('NOMBRE')),
        );
    }

    /**
     * Bills.
     *
     * @return HasMany
     */
    public function bills(): HasMany
    {
        return $this->hasMany(Bill::class, 'VENDEDOR_ID', 'VENDEDOR_ID');
    }
}
