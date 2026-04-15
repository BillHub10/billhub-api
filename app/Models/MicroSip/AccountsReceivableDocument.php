<?php

namespace App\Models\MicroSip;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class AccountsReceivableDocument extends Model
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
    protected $table = 'DOCTOS_CC';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'DOCTO_CC_ID';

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
     * Outstanding balance scope.
     *
     * @param Builder $query
     * @return Builder
     */
    public function scopeWithOutstandingBalance(Builder $query): Builder
    {
        return $query->addSelect([
            'outstanding_balance' => DB::raw(
                "(
                SELECT saldo_cargo
                FROM saldo_cargo_cc_s(
                    DOCTOS_CC.DOCTO_CC_ID,
                    CURRENT_DATE,
                    0,
                    'N',
                    NULL
                )
            )"
            ),
        ]);
    }

    /**
     * Applied amount scope.
     *
     * @param Builder $query
     * @return Builder
     */
    public function scopeWithAppliedAmount(Builder $query): Builder
    {
        return $query->addSelect([
            'applied_amount' => DB::raw(
                "(SELECT importe_credito FROM importes_creditos_cc(DOCTOS_CC.DOCTO_CC_ID))"
            ),
        ]);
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
     * Linked sales documents.
     *
     * @return HasMany
     */
    public function documentLinks(): HasMany
    {
        return $this->hasMany(
            DocumentLink::class,
            'DOCTO_DEST_ID',
            'DOCTO_CC_ID'
        );
    }
}
