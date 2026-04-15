<?php


namespace App\Models\MicroSip;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Branch extends Model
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
    protected $table = 'SUCURSALES';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'SUCURSAL_ID';

    /**
     * Parent branch.
     *
     * @return BelongsTo
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'SUCURSAL_PADRE_ID', 'SUCURSAL_PADRE_ID');
    }
}
