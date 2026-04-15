<?php

namespace App\Models\MicroSip;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Bill extends Model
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
    protected $table = 'DOCTOS_VE';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'DOCTOS_VE_ID';

    /**
     * Scope a query to include all default relationships.
     *
     * @param  Builder  $query
     * @return Builder
     */
    public function scopeWithAllRelations(Builder $query): Builder
    {
        return $query->with([
            'customFields',
            'company',
            'client.address',
            'client.seller',
            'details.item.additionalData',
            'details.item.keys',
            'details.item.line',
            'details.item.mainKey',
            'details.item.satKey',
            'payments',
            'complements',
        ]);
    }

    /**
     * Branch.
     *
     * @return BelongsTo
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'SUCURSAL_ID', 'SUCURSAL_ID');
    }

    /**
     * Client
     *
     * @return BelongsTo
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'CLIENTE_ID', 'CLIENTE_ID');
    }

    /**
     * Company.
     *
     * @return BelongsTo
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'DATOS_EMPRESA_ID', 'DATOS_EMPRESA_ID');
    }

    /**
     * Details.
     *
     * @return HasMany
     */
    public function details(): HasMany
    {
        return $this->hasMany(BillDetail::class, 'DOCTO_VE_ID', 'DOCTO_VE_ID');
    }

    /**
     * Seller.
     *
     * @return BelongsTo
     */
    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class, 'VENDEDOR_ID', 'VENDEDOR_ID');
    }

    /**
     * Payments.
     *
     * @return HasManyThrough
     */
    public function payments(): HasManyThrough
    {
        return $this->hasManyThrough(
            AccountsReceivableDocument::class,
            DocumentLink::class,
            'DOCTO_FTE_ID',
            'DOCTO_CC_ID',
            'DOCTO_VE_ID',
            'DOCTO_DEST_ID'
        )->where('TIPO_DOCTO', 'C');
    }

    /**
     * Complements
     *
     * @return HasManyThrough
     */
    public function complements(): HasManyThrough
    {
        return $this->hasManyThrough(
            AccountsReceivableDocument::class,
            DocumentLink::class,
            'DOCTO_FTE_ID',
            'DOCTO_CC_ID',
            'DOCTO_VE_ID',
            'DOCTO_DEST_ID'
        )->where('TIPO_DOCTO', 'R');
    }

    /**
     * Custom fields.
     *
     * @return HasOne
     */
    public function customFields(): HasOne
    {
        return $this->hasOne(CustomField::class, 'DOCTO_VE_ID', 'DOCTO_VE_ID');
    }
}
