<?php

namespace App\Models;

use App\Models\SAT\Article69;
use App\Models\SAT\Article69B;
use App\Models\SAT\Regime;
use App\Models\Scopes\ActiveScope;
use App\Notifications\Company\CompanyStatusChanged;
use App\Traits\Filterable;
use App\Traits\Sortable;
use App\Traits\SyncFields;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Laravel\Scout\Searchable;

class Company extends Model
{
    use Filterable;
    use HasFactory;
    use HasUuids;
    use Notifiable;
    use Searchable;
    use Sortable;
    use SyncFields;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'companies';

    /**
     * Entity types.
     *
     * @var array|string[]
     */
    public static array $entityTypes = [
        'individual',
        'legal_entity',
    ];

    /**
     * Statuses.
     *
     * @var array|string[]
     */
    public static array $statuses = [
        'pending',
        'approved',
        'rejected',
        'inactive',
        'out_of_list',
        'reactivated',
        'suspended',
        'active',
        'transition',
        'collection',
        'stock',
    ];

    /**
     * Usages.
     *
     * @var array|string[]
     */
    public static array $usages = [
        'return',
        'sale',
        'assimilated',
        'internal',
        'disposable',
    ];

    /**
     * Types.
     *
     * @var array|string[]
     */
    public static array $types = [
        'internal',
        'external',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'rfc',
        'alias',
        'microsip_db',
        'google_drive_folder_id',
        'name',
        'trade_name',
        'email',
        'contact_emails',
        'type',
        'entity_type',
        'legal_entity_type',
        'start_date',
        'last_updated_date',
        'usage',
        'status',
        'status_reason',
        'blacklist',
        'blacklist_status',
        'is_internal',
        'is_active',
        'is_disposable',
        'is_return',
        'is_repse',
        'address_type',
        'address_street_name',
        'address_ext_num',
        'address_int_num',
        'address_zipcode',
        'address_state',
        'address_city',
        'address_neighborhood',
        'address_cross_street_1',
        'address_cross_street_2',
        'client_id',
        'industry_id',
        'microsip_last_synced_at',
        'created_by',
        'deactivate_at',
    ];

    /**
     * The attributes that are filterable.
     *
     * @var array<int, string>
     */
    public array $filterable = [
        'id',
        'rfc',
        'alias',
        'type',
        'entity_type',
        'is_active',
        'updated_at',
        'created_at',
    ];

    /**
     * The attributes that are sortable.
     *
     * @var array<int, string>
     */
    public array $sortable = [
        'id',
        'rfc',
        'alias',
        'name',
        'updated_at',
        'created_at',
    ];

    /**
     * Relationship fields to be synced.
     *
     * @var array|array[]
     */
    public array $syncs = [
        'client' => [
            'name',
            'email',
            'mobile',
            'is_active',
        ],
        'user' => [
            'email',
        ],
    ];

    /**
     * Reasons
     */
    public const REASON_CREATED                = 'created';
    public const REASON_MIGRATED               = 'migrated';
    public const REASON_APPROVED               = 'approved';
    public const REASON_ARTICLE_69             = 'article69';
    public const REASON_ARTICLE_69B            = 'article69b';
    public const REASON_32D_POSITIVE_1M        = '32d_positive_1m';
    public const REASON_32D_POSITIVE_6M        = '32d_positive_6m';
    public const REASON_32D_POSITIVE_7M        = '32d_positive_7m';
    public const REASON_32D_NEGATIVE_DUE_3M    = '32d_negative_due_3m';
    public const REASON_32D_NEGATIVE_DUE_6M    = '32d_negative_due_6m';
    public const REASON_32D_NEGATIVE_7M        = '32d_negative_7m';
    public const REASON_REMOVED_FROM_BLACKLIST = 'removed_from_blacklist';

    /**
     * Static mapping of reasons.
     *
     * @var array<string, string>
     */
    public static array $reasons = [
        self::REASON_CREATED                => 'custom.company.reasons.created',
        self::REASON_MIGRATED               => 'custom.company.reasons.migrated',
        self::REASON_APPROVED               => 'custom.company.reasons.approved',
        self::REASON_ARTICLE_69             => 'custom.company.reasons.article_69',
        self::REASON_ARTICLE_69B            => 'custom.company.reasons.article_69b',
        self::REASON_32D_POSITIVE_1M        => 'custom.company.reasons.32d_positive_1m',
        self::REASON_32D_POSITIVE_6M        => 'custom.company.reasons.32d_positive_6m',
        self::REASON_32D_POSITIVE_7M        => 'custom.company.reasons.32d_positive_7m',
        self::REASON_32D_NEGATIVE_DUE_3M    => 'custom.company.reasons.32d_negative_due_3m',
        self::REASON_32D_NEGATIVE_DUE_6M    => 'custom.company.reasons.32d_negative_due_6m',
        self::REASON_32D_NEGATIVE_7M        => 'custom.company.reasons.32d_negative_7m',
        self::REASON_REMOVED_FROM_BLACKLIST => 'custom.company.reasons.removed_from_blacklist',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'contact_emails' => 'array',
            'is_active' => 'boolean',
            'is_disposable' => 'boolean',
            'is_return' => 'boolean',
            'is_internal' => 'boolean',
            'microsip_last_synced_at' => 'datetime',
        ];
    }

    /**
     * Get blacklist information: [is_blacklisted, list_name|null, status|null]
     *
     * @return array{bool, string|null, string|null}
     */
    public function getBlacklistInfo(): array
    {
        // Check Article 69 list
        $record69 = Article69::where('rfc', $this->rfc)->first();

        if ($record69) {
            return [true, 'article_69', $record69->status];
        }

        // Check Article 69-B list
        $record69b = Article69B::where('rfc', $this->rfc)->first();

        if ($record69b) {
            return [true, 'article_69b', $record69b->status];
        }

        // Not blacklisted
        return [false, null, null];
    }

    /**
     * Update blacklist status for this company.
     *
     * @return void
     */
    public function updateBlacklistInfo(): void
    {
        [$isBlacklisted, $listName, $status] = $this->getBlacklistInfo();

        $this->updateQuietly([
            'status' => $isBlacklisted ? 'rejected' : $this->status,
            'status_reason' => $isBlacklisted ? ($listName === 'article69' ?
            Company::$reasons[Company::REASON_ARTICLE_69] : Company::$reasons[Company::REASON_ARTICLE_69B]) : null,
            'blacklist' => $listName,
            'blacklist_status' => $status,
        ]);

        if ($isBlacklisted) {
            $this->documentRequests()->where('company_id', $this->id)->where('description', 'created')->update([
                'status' => 'completed',
            ]);
        }

        if ($status === 'approved') {
            $this->documentRequests()->where('company_id', $this->id)->update([
                'status' => 'completed',
            ]);
        }
    }

    /**
     * Booted.
     *
     * @return void
     */
    protected static function booted(): void
    {
        if (app()->runningInConsole()) {
            return;
        }

        //static::addGlobalScope(new ActiveScope);
    }

    /**
     * Internal companies.
     *
     * @param Builder $query
     * @return void
     */
    public function scopeInternal(Builder $query): void
    {
        $query->where('is_internal', true);
    }

    /**
     * Active companies.
     *
     * @param Builder $query
     * @return void
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * External companies.
     *
     * @param Builder $query
     *  @return void
     */
    public function scopeExternal(Builder $query): void
    {
        $query->where('is_internal', false);
    }

    /**
     * Company-client accounts.
     *
     * @return HasManyThrough
     */
    public function accounts(): HasManyThrough
    {
        return $this->hasManyThrough(
            Account::class,
            Client::class,
            'id',
            'client_id',
            'client_id',
            'id'
        );
    }

    /**
     * Company-client bank accounts.
     *
     * @return HasManyThrough
     */
    public function bankAccounts(): HasManyThrough
    {
        return $this->hasManyThrough(
            BankAccount::class,
            Client::class,
            'id',
            'client_id',
            'client_id',
            'id'
        );
    }

    /**
     * Assignments.
     *
     * @return BelongsToMany
     */
    public function assignments(): BelongsToMany
    {
        return $this->belongsToMany(Assignment::class, 'assignment_company', 'company_id', 'assignment_id');
    }

    /**
     * Get the concepts associated with this company.
     *
     * @return HasMany
     */
    public function concepts(): HasMany
    {
        return $this->hasMany(Concept::class, 'company_id', 'id');
    }

    /**
     * Regimes associated with the company.
     *
     * @return BelongsToMany
     */
    public function regimes(): BelongsToMany
    {
        return $this->belongsToMany(Regime::class, 'company_sat_regime', 'company_id', 'regime_id');
    }

    /**
     * Creator.
     *
     * @return BelongsTo
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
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
     * User.
     *
     * @return HasOneThrough
     */
    public function user(): HasOneThrough
    {
        return $this->hasOneThrough(User::class, Client::class, 'id', 'id', 'client_id', 'user_id');
    }

    /**
     * Get all Documents through DocumentRequests.
     *
     * @return HasManyThrough
     */
    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    /**
     * Direct relationship to documents.
     *
     * @return MorphMany
     */
    public function directDocuments(): HasManyThrough
    {
        return $this->hasManyThrough(
            Document::class,
            DocumentRequest::class,
            'company_id',
            'documentable_id',
            'id',
            'id'
        )->where('documents.documentable_type', DocumentRequest::class);
    }

    /**
     * Get the latest document request associated with the company.
     *
     * @return HasOne
     */
    public function documentRequest(): HasOne
    {
        return $this->hasOne(DocumentRequest::class)->where('status', 'active')->latest();
    }

    /**
     * Document requests associated with the company.
     *
     * @return HasMany
     */
    public function documentRequests(): HasMany
    {
        return $this->hasMany(DocumentRequest::class);
    }

    /**
     * Associates associated with the company.
     *
     * @return BelongsToMany
     */
    public function associates(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'company_associate', 'company_id', 'user_id');
    }

    /**
     * Billers associated with the company.
     *
     * @return BelongsToMany
     */
    public function billers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'company_biller', 'company_id', 'user_id');
    }

    /**
     * Verifiers associated with the company.
     *
     * @return BelongsToMany
     */
    public function verifiers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'company_verifier', 'company_id', 'user_id');
    }

    /**
     * Get the latest opinion associated with the company.
     *
     * @return HasOne
     */
    public function latestOpinion(): HasOne
    {
        return $this->hasOne(Opinion::class, 'company_id', 'id')->latestOfMany();
    }

    /**
     * Status history.
     *
     * @return HasMany
     */
    public function statusLog(): HasMany
    {
        return $this->hasMany(CompanyStatusLog::class, 'company_id', 'id');
    }

    /**
     * Opinions associated with the company.
     *
     * @return HasMany
     */
    public function opinions(): HasMany
    {
        return $this->hasMany(Opinion::class, 'company_id', 'id');
    }

    /**
     * Get the latest csf associated with the company.
     *
     * @return HasOne
     */
    public function latestTaxSituationCertificate(): HasOne
    {
        return $this->hasOne(TaxSituationCertificate::class, 'company_id', 'id')->latestOfMany();
    }

    /**
     * TSC associated with the company.
     *
     * @return HasMany
     */
    public function taxSituationCertificates(): HasMany
    {
        return $this->hasMany(TaxSituationCertificate::class, 'company_id', 'id');
    }

    /**
     * Industry.
     *
     * @return BelongsTo
     */
    public function industry(): BelongsTo
    {
        return $this->belongsTo(Industry::class, 'industry_id', 'id');
    }

    /**
     * Internal bill request items associated with this company.
     *
     * @return HasMany
     */
    public function internalBillRequestItems(): HasMany
    {
        return $this->hasMany(InternalBillRequestItem::class, 'company_id', 'id');
    }

    /**
     * Cash providers.
     *
     * @return BelongsToMany
     */
    public function cashProviders(): BelongsToMany
    {
        return $this->belongsToMany(CashProvider::class, 'cash_provider_company', 'company_id', 'cash_provider_id');
    }

    /**
     * Get promoters by external companies.
     *
     * @return BelongsToMany
     */
    public function promotersExternal(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'company_promoter_external', 'company_id', 'user_id');
    }

    /**
     * Get promoters by internal companies.
     *
     * @return BelongsToMany
     */
    public function promotersInternal(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'company_promoter_internal', 'company_id', 'user_id');
    }

    /**
     * Users belonging to this company.
     *
     * @return BelongsToMany
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_company', 'company_id', 'user_id');
    }

    /**
     * Notify about a company status change.
     *
     * @param CompanyStatusLog $log
     * @return void
     */
    public function notifyStatusChange(CompanyStatusLog $log): void
    {
        $this->loadMissing('creator', 'promotersExternal.helpDesks.user');

        $notifiables = collect();

        if ($this->creator) {
            $notifiables->push($this->creator);
        }

        // Collect leaders (users) from help desks of all external promoters
        $leaders = $this->promotersExternal
            ->flatMap(fn ($promoter) => $promoter->helpDesks)
            ->pluck('user')
            ->filter()
            ->unique('id');

        // Get all users with role "root"
        $roots = User::whereHas('roles', function ($query) {
            $query->where('name', 'root');
        })->get();

        $notifiables = $notifiables
            ->merge($leaders)
            ->merge($roots)
            ->unique('id');

        $company = $this;

        $notifiables->each(function (User $user) use ($company, $log) {
            $user->notify(new CompanyStatusChanged($company, $log));
        });
    }

    /**
     * Get the name of the index associated with the model.
     *
     * @return string
     */
    public function searchableAs(): string
    {
        return index_name('companies');
    }

    /**
     * Reconnect to Micro SIP DB.
     *
     * @return void
     */
    public function enableMicroSip(): void
    {
        config()->set('database.connections.microsip.database', $this->microsip_db);
        DB::purge('microsip');
        DB::reconnect('microsip');
        DB::connection('microsip');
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
            'name' => $this->name,
            'alias' => $this->alias,
            'email' => $this->email,
            //'promoters_internal' => $this->promotersInternal()?->pluck('name')?->join(' '),
            //'promoters_external' => $this->promotersExternal()?->pluck('name')?->join(' '),
            'rfc' => $this->rfc,
            'is_active' => $this->is_active,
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
