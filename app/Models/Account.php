<?php

namespace App\Models;

use App\Models\Scopes\AccountScope;
use App\Traits\Filterable;
use App\Traits\Sortable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Laravel\Scout\Searchable;

class Account extends Model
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
    protected $table = 'accounts';

    /**
     * Disable timestamps.
     *
     * @var bool
     */
    public $timestamps = true;

    /**
     * Account types.
     *
     * @var array|string[]
     */
    public static array $banks = [
        'afirme',
        'banbajio',
        'banorte',
        'banregio',
        'bbva',
        'citibanamex',
        'hsbc',
        'santander',
        'scotiabank',
    ];

    /**
     * Account types.
     *
     * @var array|string[]
     */
    public static array $types = [
        'regular',
        'internal',
        'cash',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'client_id',
        'account_number',
        'name',
        'description',
        'type',
        'clabe',
        'balance',
        'opened_at',
        'is_active',
    ];

    /**
     * The attributes that are filterable.
     *
     * @var array<int, string>
     */
    protected $filterable = [
        'id',
        'client_id',
        'account_number',
        'type',
        'clabe',
        'opened_at',
        'is_commission_only',
        'is_investment',
        'is_return',
    ];

    /**
     * The attributes that are sortable.
     *
     * @var array
     */
    public array $sortable = [
        'id',
        'balance',
        'updated_at',
        'created_at',
    ];

    protected static function booted(): void
    {
        if (app()->runningInConsole()) {
            return;
        }

        static::addGlobalScope(new AccountScope);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'balance' => 'float',
        ];
    }

    /**
     * Get/set the account name.
     *
     * @return Attribute
     */
    protected function name(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value ? mb_strtoupper($value) : $value,
            set: fn ($value) => $value ? mb_strtoupper($value) : $value,
        );
    }

    /**
     * Get/set the account description.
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
     * Client.
     *
     * @return BelongsTo
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'client_id', 'id');
    }

    /**
     * Income transactions.
     *
     * @return HasMany
     */
    public function incomes(): HasMany
    {
        return $this->hasMany(Transaction::class, 'to_account_id', 'id');
    }

    /**
     * Outcome transactions.
     *
     * @return HasMany
     */
    public function outcomes(): HasMany
    {
        return $this->hasMany(Transaction::class, 'from_account_id', 'id');
    }

    /**
     * Get the branches for the account.
     *
     * @return HasMany
     */
    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class, 'account_id', 'id');
    }

    /**
     * Templates.
     *
     * @return HasMany
     */
    public function templates(): HasMany
    {
        return $this->hasMany(Template::class, 'account_id', 'id');
    }

    /**
     * Get the name of the index associated with the model.
     *
     * @return string
     */
    public function searchableAs(): string
    {
        return index_name('accounts');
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
            'account_number' => $this->account_number,
            'name' => $this->name,
            'description' => $this->description,
            'type' => $this->type,
            'client.name' => $this->client?->name ?? null,
            'client.lastname' => $this->client?->lastname ?? null,
            'client.mobile' => $this->client?->mobile ?? null,
            'client.address' => $this->client?->address ?? null,
            'client.address_2' => $this->client?->address_2 ?? null,
            'client.rfc' => $this->client?->rfc ?? null,
            'client.curp' => $this->client?->curp ?? null,
            'client.id_number' => $this->client?->id_number ?? null,
            'client.email' => $this->client?->user?->email ?? null,
            'client.state' => $this->client?->state?->name ?? null,
            'client.city' => $this->client?->city?->name ?? null,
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
