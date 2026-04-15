<?php

namespace App\Models;

use App\Traits\Filterable;
use App\Traits\Sortable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Laravel\Scout\Searchable;

class Transaction extends Model
{
    use Filterable;
    use HasFactory;
    use HasUuids;
    use Searchable;
    use Sortable;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'transactions';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'id';

    /**
     * Statuses.
     *
     * @var array<int, string>
     */
    public static array $statuses = [
        'pending',
        'completed',
        'reverted',
    ];

    /**
     * Transfer types.
     *
     * @var array<int, string>
     */
    public static array $transferTypes = [
        'internal',
        'clabe',
        'debit_card',
        'amex',
        'dispersion',
    ];

    /**
     * Transaction types.
     *
     * @var array<int, string>
     */
    public static array $types = [
        'deposit',
        'withdrawal',
        'transfer',
        'payment',
        'purchase',
        'fee',
        'interest',
        'loan_payment',
        'dividend',
        'stock_trade',
        'atm_withdrawal',
        'check',
        'credit',
        'adjustment',
        'reversal',
        'bill_pay',
        'p2p_payment',
        'return',
    ];

    /**
     * Commission bases.
     *
     * @var array|string[]
     */
    public static array $commissionBases = [
        'subtotal',
        'total',
    ];

    /**
     * Commission types.
     *
     * @var array|string[]
     */
    public static array $commissionTypes = [
        'fixed',
        'percentage',
    ];

        /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'from_account_id',
        'to_account_id',
        'to_external_account_id',
        'to_external_account_name',
        'company_id',
        'tracking_id',
        'transfer_type',
        'bank_id',
        'type',
        'status',
        'amount',
        'base_amount',
        'commission_type',
        'commission_base',
        'commission_value',
        'from_balance',
        'to_balance',
        'reference',
        'description',
        'metadata',
        'is_commission',
        'is_dispersion',
        'is_assimilated',
        'is_corporate_card',
        'completed_at',
        'reverted_at',
    ];

    /**
     * The attributes that are filterable.
     *
     * @var array<int, string>
     */
    protected $filterable = [
        'id',
        'from_account_id',
        'to_account_id',
        'to_external_account_id',
        'cash_provider_id',
        'company_id',
        'tracking_id',
        'transfer_type',
        'bank_id',
        'type',
        'status',
        'reference',
        'is_commission',
        'is_dispersion',
        'is_assimilated',
        'created_at',
        'updated_at',
        'completed_at',
        'reverted_at',
    ];

    /**
     * The attributes that are sortable.
     *
     * @var array<int, string>
     */
    public array $sortable = [
        'id',
        'amount',
        'created_at',
        'updated_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'is_commission' => 'boolean',
        'is_dispersion' => 'boolean',
        'is_assimilated' => 'boolean',
        'amount' => 'float',
        'base_amount' => 'float',
        'from_balance' => 'float',
        'to_balance' => 'float',
        'completed_at' => 'datetime',
        'reverted_at' => 'datetime',
        'metadata' => 'array',
    ];

    /**
     * Get/set the transaction description.
     *
     * @return Attribute
     */
    protected function description(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value ? mb_strtoupper($value) : $value,
            set: fn ($value) => $value ? mb_strtoupper($value) : $value,
        );
    }

    /**
     * Get/set the transaction status.
     *
     * @return Attribute
     */
    protected function status(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value ? mb_strtolower($value) : $value,
            set: fn ($value) => $value ? mb_strtolower($value) : $value,
        );
    }

    /**
     * Get/set the transaction transfer type.
     *
     * @return Attribute
     */
    protected function transferType(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value ? mb_strtolower($value) : $value,
            set: fn ($value) => $value ? mb_strtolower($value) : $value,
        );
    }

    /**
     * Get/set the transaction type.
     *
     * @return Attribute
     */
    protected function type(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value ? mb_strtolower($value) : $value,
            set: fn ($value) => $value ? mb_strtolower($value) : $value,
        );
    }

    /**
     * Get/set the transaction external account name.
     *
     * @return Attribute
     */
    protected function toExternalAccountName(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value ? mb_strtoupper($value) : $value,
            set: fn ($value) => $value ? mb_strtoupper($value) : $value,
        );
    }

    /**
     * Get/set the has_fee flag.
     *
     * @return Attribute
     */
    protected function hasFee(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $this->base_amount !== $this->amount,
        );
    }

    /**
     * Bank.
     *
     * @return BelongsTo
     */
    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class, 'bank_id', 'id');
    }

    /**
     * From account.
     *
     * @return BelongsTo
     */
    public function from(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'from_account_id', 'id');
    }

    /**
     * To account.
     *
     * @return BelongsTo
     */
    public function to(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'to_account_id', 'id');
    }

    /**
     * Cash provider.
     *
     * @return BelongsTo
     */
    public function cashProvider(): BelongsTo
    {
        return $this->belongsTo(CashProvider::class, 'cash_provider_id', 'id');
    }

    /**
     * Modify the query used to retrieve models when making all the models searchable.
     *
     * @param Builder $query
     * @return Builder
     */
    protected function makeAllSearchableUsing(Builder $query): Builder
    {
        return $query->with([
            'bank',
            'cashProvider',
            'from.client',
            'to.client',
        ]);
    }

    /**
     * Get the name of the index associated with the model.
     *
     * @return string
     */
    public function searchableAs(): string
    {
        return index_name('transactions');
    }

    /**
     * Get the indexable data array for the model.
     *
     * @return array
     */
    public function toSearchableArray(): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'status' => $this->status,
            'description' => $this->description,
            'reference' => $this->reference,
            'amount' => $this->amount,
            'to_external_account_id' => $this->to_external_account_id,
            'to_external_account_name' => $this->to_external_account_name,
            'created_at' => $this->created_at,
            'tracking_id' => $this->tracking_id,
            'bank.code' => $this->bank?->code,
            'bank.name' => $this->bank?->name,
            'from.client.fullname' => $this->from?->client?->fullname,
            'from.account_number' => $this->from?->account_number,
            'to.client.fullname' => $this->to?->account_number,
            'to.account_number' => $this->to?->client?->fullname,
        ];
    }

    /**
     * Get the value used to index the model.
     *
     * @return string
     */
    public function getScoutKey(): string
    {
        return $this->id;
    }

    /**
     * Get the key name used to index the model.
     *
     * @return string
     */
    public function getScoutKeyName(): string
    {
        return 'id';
    }
}
