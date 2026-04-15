<?php

namespace App\Models;

use App\Traits\Filterable;
use App\Traits\Sortable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Laravel\Scout\Searchable;

class BankAccount extends Model
{
    use Filterable;
    use HasFactory;
    use Searchable;
    use Sortable;
    use HasUuids;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'bank_accounts';

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = true;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int,string>
     */
    protected $fillable = [
        'client_id',
        'bank_id',
        'branch',
        'account_number',
        'clabe',
        'balance',
        'currency',
        'usage',
        'is_active',
        'is_commission_only',
        'is_investment',
        'is_return',

        'bank_package',
        'has_fx_agreement',
        'fx_advisor_name',
        'fx_advisor_email',
        'fx_advisor_phone',
        'branch_executive_name',
        'branch_executive_phone',

        // Status
        'status',
        'legal_status',
        'out_of_list_at',
        'canceled_at',

        // Bank products
        'has_checkbook',

        // Business info
        'business_name',
        'business_line',
        'rfc',

        // Contacts
        'representative_name',
        'secondary_representative_name',
        'signing_user_name',
        'contact_email',
        'contact_phone',
        'address',
        'branch_name',

        // Token / credentials
        'mail_password',
        'token_expiration_date',
        'token_days',
        'token_serial_number',
        'token_status',

        // Accounting / contract
        'accounting_notes',
        'contract_type',

        // Credit card
        'credit_card_number',
        'credit_card_exp_month',
        'credit_card_exp_year',

        // Debit card
        'debit_card_number',
        'debit_card_exp_month',
        'debit_card_exp_year',

        // Fees
        'monthly_commission',
        'spei_commission',
    ];

    /**
     * The attributes that are filterable.
     *
     * @var array<int,string>
     */
    protected $filterable = [
        'id',
        'client_id',
        'bank_id',
        'account_number',
        'clabe',
        'is_active',
        'is_commission_only',
        'is_internal',
        'is_investment',
        'is_return',

        'status',
        'legal_status',
        'out_of_list_at',
        'canceled_at',
        'has_checkbook',
        'business_name',
        'rfc',
        'contact_email',
        'branch_name',
        'token_status',
        'contract_type',
    ];

    /**
     * The attributes that are sortable.
     *
     * @var array<int,string>
     */
    public array $sortable = [
        'id',
        'bank_id',
        'account_number',
        'balance',
        'created_at',
        'updated_at',

        'status',
        'out_of_list_at',
        'canceled_at',
        'token_expiration_date',
        'monthly_commission',
        'spei_commission',
    ];

    /**
     * Statuses.
     *
     * @var array<int,string>
     */
    public static array $statuses = [
        'inactive',
        'out_of_list',
        'suspended',
        'active',
        'transition',
        'collection',
        'stock',
    ];

    /**
     * Usages.
     *
     * @var array<int,string>
     */
    public static array $usages = [
        'return',
        'sale',
        'assimilated',
        'internal',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string,string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_commission_only' => 'boolean',
            'is_internal' => 'boolean',
            'is_investment' => 'boolean',
            'is_return' => 'boolean',

            'has_checkbook' => 'boolean',

            'out_of_list_at' => 'date',
            'canceled_at' => 'date',
            'token_expiration_date' => 'date',

            'balance' => 'float',
            'token_days' => 'integer',
            'monthly_commission' => 'decimal:2',
            'spei_commission' => 'decimal:2',

            'credit_card_exp_month' => 'integer',
            'credit_card_exp_year' => 'integer',

            'debit_card_exp_month' => 'integer',
            'debit_card_exp_year' => 'integer',

            // Stored encrypted (VARCHAR 1024)
            'mail_password' => 'encrypted',
        ];
    }

    /**
     * Get/set the account number.
     *
     * @return Attribute
     */
    protected function accountNumber(): Attribute
    {
        return Attribute::make(
            get: function ($value) {
                if (empty($value)) {
                    return null;
                }

                return str_pad(
                    preg_replace('/\D/', '', $value),
                    12,
                    '0',
                    STR_PAD_LEFT
                );
            },
            set: function ($value) {
                if (empty($value)) {
                    return null;
                }

                $clean = preg_replace('/\D/', '', (string) $value);

                if ($clean === '') {
                    return null;
                }

                return str_pad($clean, 12, '0', STR_PAD_LEFT);
            }
        );
    }

    /**
     * Get/set the clabe.
     *
     * @return Attribute
     */
    protected function clabe(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value ? mb_strtoupper($value) : $value,
            set: fn ($value) => $value ? mb_strtoupper($value) : $value,
        );
    }

    /**
     * Get/set RFC.
     *
     * @return Attribute
     */
    protected function rfc(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value ? mb_strtoupper(trim($value)) : $value,
            set: fn ($value) => $value ? mb_strtoupper(trim($value)) : $value,
        );
    }

    /**
     * Get/set contact email.
     *
     * @return Attribute
     */
    protected function contactEmail(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value ? mb_strtolower(trim($value)) : $value,
            set: fn ($value) => $value ? mb_strtolower(trim($value)) : $value,
        );
    }

    /**
     * Determine if the bank account has a credit card.
     *
     * @return Attribute
     */
    protected function hasCreditCard(): Attribute
    {
        return Attribute::make(
            get: fn () => !empty($this->credit_card_number),
        );
    }

    /**
     * Determine if the bank account has a debit card.
     *
     * @return Attribute
     */
    protected function hasDebitCard(): Attribute
    {
        return Attribute::make(
            get: fn () => !empty($this->debit_card_number),
        );
    }

    /**
     * Bank relationship.
     *
     * @return BelongsTo
     */
    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class, 'bank_id', 'id');
    }

    /**
     * Client relationship.
     *
     * @return BelongsTo
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'client_id', 'id');
    }

    /**
     * Bank account documents.
     *
     * @return MorphMany
     */
    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    /**
     * Holds.
     *
     * @return HasMany
     */
    public function holds(): HasMany
    {
        return $this->hasMany(BankAccountHold::class, 'bank_account_id', 'id');
    }

    /**
     * Statuses.
     *
     * @return HasMany
     */
    public function statuses(): HasMany
    {
        return $this->hasMany(
            related: new class extends Model {
                protected $table = 'bank_account_statuses';
                public $timestamps = false;
                protected $guarded = [];
            },
            foreignKey: 'bank_account_id',
            localKey: 'id'
        );
    }

    /**
     * Checkbooks.
     *
     * @return HasMany
     */
    public function checkbooks(): HasMany
    {
        return $this->hasMany(BankAccountCheckbook::class, 'bank_account_id', 'id');
    }

    /**
     * Active checkbooks.
     *
     * @return HasMany
     */
    public function activeCheckbooks(): HasMany
    {
        return $this->checkbooks()->where('is_active', true);
    }

    /**
     * Upload history.
     *
     * @return HasMany
     */
    public function uploads(): HasMany
    {
        return $this->hasMany(BankAccountUpload::class, 'bank_account_id', 'id');
    }

    /**
     * Last upload.
     *
     * @return HasOne
     */
    public function latestUpload(): HasOne
    {
        return $this->hasOne(BankAccountUpload::class, 'bank_account_id', 'id')
            ->latestOfMany();
    }

    /**
     * Get the name of the index associated with the model.
     *
     * @return string
     */
    public function searchableAs(): string
    {
        return index_name('bank_accounts');
    }

    /**
     * Get the indexable data array for the model.
     *
     * @return array<string,mixed>
     */
    public function toSearchableArray(): array
    {
        return [
            'id' => $this->id,
            'account_number' => $this->account_number,
            'clabe' => $this->clabe,
            'bank_name' => $this->bank?->name,
            'bank_code' => $this->bank?->code,
            'company' => $this->client?->company?->name,
            'rfc' => $this->client?->company?->rfc,
            'business_name' => $this->business_name,
            'contact_email' => $this->contact_email,
            'representative_name' => $this->representative_name,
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
