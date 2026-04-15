<?php

namespace App\Models;

use App\Traits\Filterable;
use App\Traits\Sortable;
use App\Traits\SyncFields;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Laravel\Scout\Searchable;

class Client extends Model
{
    use Filterable;
    use HasFactory;
    use HasUuids;
    use Searchable;
    use Sortable;
    use SyncFields;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'clients';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'id';

    /**
     * Client types.
     *
     * @var array|string[]
     */
    public static array $types = [
        'internal',
        'regular',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'client_number',
        'type',
        'name',
        'lastname',
        'email',
        'mobile',
        'is_active',
    ];

    /**
     * The attributes that are filterable.
     *
     * @var array<int, string>
     */
    protected $filterable = [
        'id',
        'client_number',
        'type',
        'country_id',
        'state_id',
        'city_id',
        'user_id',
    ];

    /**
     * The attributes that are sortable.
     *
     * @var array
     */
    public array $sortable = [
        'id',
        'updated_at',
        'created_at',
    ];

    /**
     * Fields to be synced.
     *
     * @var array|array[]
     */
    public array $syncs = [
        'user' => [
            'name',
            'lastname',
            'email',
            'mobile',
        ],
        'company' => [
            'is_active',
        ],
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * Get all clients type "legal_entity".
     *
     * @param Builder $query
     * @return void
     */
    public function scopeCompanies(Builder $query): void
    {
        $query->where('type', '=', 'legal_entity');
    }

    /**
     * Get/set the client's name.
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
     * Get/set the client's lastname.
     *
     * @return Attribute
     */
    protected function lastname(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value ? mb_strtoupper($value) : $value,
            set: fn ($value) => $value ? mb_strtoupper($value) : $value,
        );
    }

    /**
     * Get/set the client's alias.
     *
     * @return Attribute
     */
    protected function alias(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value ? mb_strtoupper($value) : $value,
            set: fn ($value) => $value ? mb_strtoupper($value) : $value,
        );
    }

    /**
     * Get/set the client's address.
     *
     * @return Attribute
     */
    protected function address(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value ? mb_strtoupper($value) : $value,
            set: fn ($value) => $value ? mb_strtoupper($value) : $value,
        );
    }

    /**
     * Get/set the client's address 2.
     *
     * @return Attribute
     */
    protected function address2(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value ? mb_strtoupper($value) : $value,
            set: fn ($value) => $value ? mb_strtoupper($value) : $value,
        );
    }

    /**
     * Get/set the client's RFC.
     *
     * @return Attribute
     */
    protected function rfc(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value ? mb_strtoupper($value) : $value,
            set: fn ($value) => $value ? mb_strtoupper($value) : $value,
        );
    }

    /**
     * Full name.
     *
     * @return Attribute
     */
    public function fullname(): Attribute
    {
        return Attribute::make(
            get: fn () => trim("{$this->name} {$this->lastname}"),
        );
    }

    /**
     * Get/set the client type.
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
     * Client user.
     *
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    /**
     * Client company.
     *
     * @return HasOne
     */
    public function company(): HasOne
    {
        return $this->hasOne(Company::class, 'client_id', 'id');
    }

    /**
     * Client country.
     *
     * @return BelongsTo
     */
    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'country_id', 'id');
    }

    /**
     * State country.
     *
     * @return BelongsTo
     */
    public function industry(): BelongsTo
    {
        return $this->belongsTo(Industry::class, 'industry_id', 'id');
    }

    /**
     * Client state.
     *
     * @return BelongsTo
     */
    public function state(): BelongsTo
    {
        return $this->belongsTo(State::class, 'state_id', 'id');
    }

    /**
     * Client city.
     *
     * @return BelongsTo
     */
    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class, 'city_id', 'id');
    }

    /**
     * Concepts associated with the client.
     *
     * @return BelongsToMany
     */
    public function concepts(): BelongsToMany
    {
        return $this->belongsToMany(Concept::class, 'concept_client', 'client_id', 'concept_id');
    }

    /**
     * Promoter fees.
     *
     * @return BelongsToMany
     */
    public function fees(): BelongsToMany
    {
        return $this->belongsToMany(Fee::class, 'fee_promoter', 'client_id', 'fee_id');
    }

    /**
     * Client accounts.
     *
     * @return HasMany
     */
    public function accounts(): HasMany
    {
        return $this->hasMany(Account::class, 'client_id', 'id');
    }

    /**
     * Client bank accounts.
     *
     * @return HasMany
     */
    public function bankAccounts(): HasMany
    {
        return $this->hasMany(BankAccount::class, 'client_id', 'id');
    }

    /**
     * Accounts visible to promoters.
     *
     * @return BelongsToMany
     */
    public function promoterAccounts(): BelongsToMany
    {
        return $this->belongsToMany(Account::class, 'client_account', 'client_id', 'account_id')
            ->withPivot('promoter_id');
    }

    /**
     * Get the name of the index associated with the model.
     *
     * @return string
     */
    public function searchableAs(): string
    {
        return index_name('clients');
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
            'client_number' => $this->client_number,
            'name' => $this->name,
            'lastname' => $this->lastname,
            'email' => $this->email,
            'alias' => $this->alias,
            'mobile' => $this->mobile,
            'address' => $this->address,
            'address_2' => $this->address_2,
            'rfc' => $this->rfc,
            'curp' => $this->curp,
            'id_number' => $this->id_number,
            'state' => $this->state?->name ?? null,
            'city' => $this->city?->name ?? null,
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
