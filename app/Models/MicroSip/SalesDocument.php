<?php

namespace App\Models\MicroSip;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SalesDocument extends Model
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
    protected $primaryKey = 'DOCTO_VE_ID';

    /**
     * Indicates if the IDs are auto-incrementing.
     *
     * @var bool
     */
    public $incrementing = true;

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * Scope a query to include all default relationships.
     *
     * @param  Builder  $query
     * @return Builder
     */
    public function scopeBills(Builder $query): Builder
    {
        return $query->where('TIPO_DOCTO', 'F');
    }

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
            'paymentCondition',
            'complements',
            'createdByUser',
        ]);
    }

    /**
     * Accessor for amount.
     *
     * @return Attribute
     */
    protected function amount(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $this->IMPORTE_NETO
        );
    }

    /**
     * Accessor for CFDI usage.
     *
     * @return Attribute
     */
    protected function cfdiUsage(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => trim(strtolower($this->USO_CFDI))
        );
    }

    /**
     * Accessor for payment method.
     *
     * @return Attribute
     */
    protected function paymentMethod(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $this->FORMA_PAGO ? trim(strtolower($this->FORMA_PAGO)) : null
        );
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
     * Client.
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
     * Creator user.
     *
     * @return BelongsTo
     */
    public function createdByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'USUARIO_CREADOR', 'NOMBRE');
    }

    /**
     * Payment condition.
     *
     * @return BelongsTo
     */
    public function paymentCondition(): BelongsTo
    {
        return $this->belongsTo(PaymentCondition::class, 'COND_PAGO_ID', 'COND_PAGO_ID');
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
     * Linked accounts receivable documents.
     *
     * @return HasMany
     */
    public function documentLinks(): HasMany
    {
        return $this->hasMany(DocumentLink::class, 'DOCTO_VE_ID', 'DOCTO_VE_ID');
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
