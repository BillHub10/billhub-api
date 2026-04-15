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
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Laravel\Scout\Searchable;
use App\Models\MicroSip\Bill as MicroSipBill;

class InternalBill extends Model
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
    protected $table = 'internal_bills';

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = true;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'id',
        'internal_bill_request_id',
        'internal_id',
        'microsip_id',
        'folio',
        'tracking_id',
        'issuer_company_id',
        'receiver_company_id',
        'amount',
        'paid_amount',
        'payment_id',
        'status',
        'billing_status',
        'type',
        'cancellation_reason',
    ];

    /**
     * The attributes that are filterable.
     *
     * @var array<int, string>
     */
    protected $filterable = [
        'id',
        'tracking_id',
        'issuer_company_id',
        'receiver_company_id',
        'amount',
        'payment_id',
        'internal_id',
        'type',
        'status',
        'created_at',
        'updated_at',
    ];

    /**
     * The attributes that are sortable.
     *
     * @var array
     */
    public array $sortable = [
        'id',
        'issuer_company_id',
        'receiver_company_id',
        'assigned_user_id',
        'amount',
        'payment_id',
        'type',
        'created_at',
        'updated_at',
    ];

    /**
     * Types.
     *
     * @var array|string[]
     */
    public static array $types = [
        'single',
        'package',
    ];

    /**
     * Cancellation reasons.
     */
    public const CANCELLATION_REASONS = [
        'billing.error.amount'  => 'custom.billing.error.amount',
        'billing.error.cfdi'    => 'custom.billing.error.cfdi',
        'billing.wrong.company' => 'custom.billing.wrong.company',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
        ];
    }

    /**
     * Booted method for model events.
     *
     * @return void
     */
    protected static function booted(): void
    {
        static::addGlobalScope('treasury', function (Builder $builder) {
            $user = Auth::user();

            if ($user && $user->hasRole('treasury.staff')) {
                $builder->where('type', 'package');
            }
        });

        static::creating(function (InternalBill $bill) {
            $latest = static::query()
                ->whereNotNull('internal_id')
                ->orderByDesc('created_at')
                ->value('internal_id');

            if ($latest && preg_match('/I-(\d+)/', $latest, $matches)) {
                $nextNumber = (int) $matches[1] + 1;
            } else {
                $nextNumber = 1;
            }

            $bill->internal_id = 'I-' . str_pad($nextNumber, 7, '0', STR_PAD_LEFT);
        });
    }

    /**
     * Get the cancellation reason.
     *
     * @return Attribute
     */
    protected function cancellationReasonText(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $this->cancellation_reason ? __(self::CANCELLATION_REASONS[$this->cancellation_reason]) : $value
        );
    }

    /**
     * Amount still unpaid.
     *
     * @return Attribute
     */
    protected function remainingAmount(): Attribute
    {
        return Attribute::make(
            get: fn () => max(0, (float) $this->amount - (float) $this->paid_amount),
        );
    }

    /**
     * Is fully paid.
     *
     * @return bool
     */
    public function isPaid(): bool
    {
        return (float) $this->paid_amount >= (float) $this->amount;
    }

    /**
     * Latest area statuses (workflow progress).
     *
     * @return HasMany
     */
    public function latestAreaStatuses(): HasMany
    {
        return $this->hasMany(InternalBillAreaStatus::class, 'internal_bill_id', 'id')
            ->whereIn('id', function ($query) {
                $query->select(DB::raw('MAX(id)'))
                    ->from('internal_bill_area_statuses as ibas')
                    ->whereColumn('ibas.internal_bill_id', 'internal_bill_area_statuses.internal_bill_id')
                    ->groupBy('ibas.area_id');
            });
    }

    /**
     * User.
     *
     * @return BelongsTo
     */
    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id', 'id');
    }

    /**
     * Issuer company.
     *
     * @return BelongsTo
     */
    public function issuer(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'issuer_company_id', 'id');
    }

    /**
     * Receiver.
     *
     * @return BelongsTo
     */
    public function receiver(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'receiver_company_id', 'id');
    }

    /**
     * Request.
     *
     * @return BelongsTo
     */
    public function request(): BelongsTo
    {
        return $this->belongsTo(InternalBillRequest::class, 'internal_bill_request_id', 'id');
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
     * Area statuses (workflow progress).
     *
     * @return HasMany
     */
    public function areaStatuses(): HasMany
    {
        return $this->hasMany(InternalBillAreaStatus::class, 'internal_bill_id', 'id');
    }

    /**
     * Get microsip bill.
     *
     * @return Bill|null
     */
    public function microSipBill(): ?MicroSipBill
    {
        $issuer = $this->issuer;

        if (! $issuer) {
            return null;
        }

        $issuer->enableMicroSip();

        return MicroSipBill::query()
            ->whereHas('customFields', function ($query) {
                $query->where('INTERNAL_ID', $this->internal_id);
            })
            ->first();
    }


    /**
     * Get the name of the index associated with the model.
     *
     * @return string
     */
    public function searchableAs(): string
    {
        return index_name('internal_bills');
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
            'issuer_company_id' => $this->issuer_company_id,
            'receiver_company_id' => $this->receiver_company_id,
            'amount' => $this->amount,
            'payment_id' => $this->payment_id,
            'internal_id' => $this->internal_id,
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

}
