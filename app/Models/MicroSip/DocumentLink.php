<?php

namespace App\Models\MicroSip;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentLink extends Model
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
    protected $table = 'DOCTOS_ENTRE_SIS';

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * The primary key for the model.
     *
     * @var string|null
     */
    protected $primaryKey = null;

    /**
     * Indicates if the IDs are auto-incrementing.
     *
     * @var bool
     */
    public $incrementing = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'DOCTO_VE_ID',
        'DOCTO_CC_ID',
    ];

    /**
     * Payments scope.
     *
     * @param Builder $query
     * @return Builder
     */
    public function scopePayments(Builder $query): Builder
    {
        return $query->where('TIPO_DOCTO', 'C');
    }

    /**
     * Complements scope.
     *
     * @param Builder $query
     * @return Builder
     */
    public function scopeComplements(Builder $query): Builder
    {
        return $query->where('TIPO_DOCTO', 'R');
    }

    /**
     * Outgoing document (Ventas).
     *
     * @return BelongsTo
     */
    public function salesDocument(): BelongsTo
    {
        return $this->belongsTo(SalesDocument::class, 'DOCTO_VE_ID', 'DOCTO_VE_ID');
    }

    /**
     * Incoming document (Cuentas por Cobrar).
     *
     * @return BelongsTo
     */
    public function accountsReceivableDocument(): BelongsTo
    {
        return $this->belongsTo(AccountsReceivableDocument::class, 'DOCTO_CC_ID', 'DOCTO_CC_ID');
    }
}
