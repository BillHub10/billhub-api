<?php

namespace App\Models;

use App\Enums\InternalBillRequestCancellationReason;
use App\Traits\Filterable;
use App\Traits\Sortable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\DB;
use Laravel\Scout\Searchable;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class InternalBillRequest extends Model
{
    use Filterable;
    use HasFactory;
    use HasUuids;
    use LogsActivity;
    use Searchable;
    use Sortable;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'internal_bill_requests';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'type',
        'receiver_company_id',
        'provider_id',
        'bank_account_id',
        'provider_clabe',
        'amount',
        'requested_amount',
        'hours',
        'status',
        'cancellation_reason',
        'canceled_by',
        'created_by',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected $casts = [
        'amount' => 'decimal:2',
        'requested_amount' => 'decimal:2',
        'hours' => 'integer',
    ];

    /**
     * Attributes to be logged.
     *
     * @var array<int, string>
     */
    protected static array $logOnly = [
        'receiver_company_id',
        'provider_id',
        'bank_account_id',
        'provider_clabe',
        'amount',
        'requested_amount',
        'hours',
    ];

    /**
     * Single scope.
     *
     * @param $query
     * @return mixed
     */
    public function scopeSingle(Builder $query): mixed
    {
        return $query->where('type', 'single');
    }

    /**
     * Package scope.
     *
     * @param Builder $query
     * @return mixed
     */
    public function scopePackage(Builder $query): mixed
    {
        return $query->where('type', 'package');
    }

    /**
     * Scope requests visible for a user.
     *
     * @param Builder $query
     * @param User $user
     * @return Builder
     */
    public function scopeVisibleForUser(Builder $query, User $user): Builder
    {
        $fullAccessRoles = [
            'verification.director',
            'verification.supervisor',
            'verification.leader',
        ];

        $canSeeAll = $user->roles
            ->pluck('name')
            ->intersect($fullAccessRoles)
            ->isNotEmpty();

        if ($canSeeAll) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($user) {
            $q->whereHas('areaStatuses', function (Builder $sub) use ($user) {
                $sub->where('assigned_user_id', $user->id);
                // ->where('is_active', true);
            })
                ->orWhere('created_by', $user->id);
        });
    }

    /**
     * Canceled by.
     *
     * @return BelongsTo
     */
    public function canceledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'canceled_by', 'id');
    }

    /**
     * Receiver.
     *
     * @return BelongsTo
     */
    public function receiver(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'receiver_company_id');
    }

    /**
     * Provider.
     *
     * @return BelongsTo
     */
    public function provider(): BelongsTo
    {
        return $this->belongsTo(CashProvider::class, 'provider_id');
    }

    /**
     * Bank account.
     *
     * @return BelongsTo
     */
    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class, 'bank_account_id', 'id');
    }

    /**
     * Bills.
     *
     * @return HasMany
     */
    public function bills(): HasMany
    {
        return $this->hasMany(InternalBill::class, 'internal_bill_request_id', 'id');
    }

    /**
     * Items.
     *
     * @return HasMany
     */
    public function items(): HasMany
    {
        return $this->hasMany(InternalBillRequestItem::class, 'internal_bill_request_id', 'id');
    }

    /**
     * Latest area statuses (workflow progress).
     *
     * @return HasMany
     */
    public function latestAreaStatuses(): HasMany
    {
        return $this->hasMany(InternalBillRequestAreaStatus::class, 'internal_bill_request_id', 'id')
            ->whereIn('id', function ($query) {
                $query->select(DB::raw('MAX(id)'))
                    ->from('internal_bill_request_area_statuses as ibras')
                    ->whereColumn('ibras.internal_bill_request_id', 'internal_bill_request_area_statuses.internal_bill_request_id')
                    ->groupBy('ibras.area_id');
            });
    }

    /**
     * Area statuses (workflow progress).
     *
     * @return HasMany
     */
    public function areaStatuses(): HasMany
    {
        return $this->hasMany(InternalBillRequestAreaStatus::class, 'internal_bill_request_id', 'id');
    }

    /**
     * Active area statuses.
     *
     * @return HasMany
     */
    public function activeAreaStatuses(): HasMany
    {
        return $this->areaStatuses()->where('is_active', true);
    }

    /**
     * Payments morph relation.
     *
     * @return MorphMany
     */
    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable');
    }

    /**
     * Get the name of the index associated with the model.
     *
     * @return string
     */
    public function searchableAs(): string
    {
        return index_name('internal_bill_requests');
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
            'receiver_company_id' => $this->receiver_company_id,
            'requested_amount' => $this->requested_amount,
            'bank_account_id' => $this->bank_account_id,
            'type' => $this->type,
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

    /**
     * Recalculate and update the global status of the request
     * based on its items.
     *
     * Rules:
     * - All items pending               → pending
     * - At least one pending            → verification
     * - All items verified              → billing
     * - All items completed             → billing
     * - Only when external invoices completed → completed
     *
     * @return void
     */
    public function refreshStatus(): void
    {
        $items = $this->items()->get();

        if ($items->isEmpty()) {
            return;
        }

        $statuses = $items->pluck('status')->unique()->values();

        if ($statuses->count() === 1 && $statuses->first() === 'pending') {
            $this->update(['status' => 'pending']);
            return;
        }

        if ($statuses->contains('pending')) {
            $this->update(['status' => 'verification']);
            return;
        }

        if ($statuses->count() === 1 && $statuses->first() === 'verified') {
            $this->update(['status' => 'billing']);
            return;
        }

        // If all items are completed, invoices are created but not finalized
        if ($statuses->count() === 1 && $statuses->first() === 'completed') {
            $this->update(['status' => 'billing']);
            return;
        }
    }

    /**
     * Cancel.
     *
     * @param string|null $reason
     * @param string|null $userId
     * @return void
     */
    public function cancel(?string $reason = null, ?string $userId = null): void
    {
        DB::transaction(function () use ($reason, $userId) {
            $this->update([
                'status' => 'canceled',
                'cancellation_reason' => $reason,
                'canceled_by' => $userId,
            ]);

            $this->activeAreaStatuses()->each(function ($areaStatus) use ($userId) {
                $areaStatus->update([
                    'status_id'    => Status::where('code', 'canceled')->first()->id,
                    'is_active' => false,
                    'ended_at'  => now(),
                    'completed_by' => $userId,
                ]);
            });
        });
    }

    /**
     * Activity log configuration.
     *
     * @return LogOptions
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(self::$logOnly)
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->setDescriptionForEvent(fn (string $eventName) => "transaction.events.$eventName");
    }
}
