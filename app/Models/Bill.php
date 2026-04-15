<?php

namespace App\Models;

use App\Models\SAT\Regime;
use App\Traits\Filterable;
use App\Traits\Sortable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Laravel\Scout\Searchable;

class Bill extends Model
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
    protected $table = 'bills';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'client_id',
        'account_id',
        'template_id',
        'type',
        'regime_id',
        'is_draft',
        'status_id',
        'industry_id',
        'company_id',
        'causer_id',
        'help_desk_id',
        'tracking_id',
        'notes',
        'total',
        'cfdi_usage',
        'payment_type',
        'payment_method',
        'seller_id',
        'commission_seller_id',
        'commission_type',
        'commission_value',
        'commission_base',
        'commission_total',
        'commissions',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'is_draft' => 'boolean',
        'commissions' => 'array',
    ];

    /**
     * Cancellation reasons.
     *
     * @var array<string>
     */
    public static array $cancellationReasons = [
        'customer_request',
        'billing_error',
        'duplicate',
    ];

    /**
     * Bill types.
     *
     * @var array<string>
     */
    public static array $types = [
        'quotation',
        'credit',
        'provisional',
        'full',
    ];

    /**
     * Usages.
     *
     * @var array<string>
     */
    public static array $usages = [
        'G01', 'G02', 'G03', 'I01', 'I02', 'I03', 'I04', 'I05', 'I06', 'I07', 'I08',
        'D01', 'D02', 'D03', 'D04', 'D05', 'D06', 'D07', 'D08', 'D09', 'D10',
        'S01', 'CP01', 'CN01',
    ];

    /**
     * Payment types.
     *
     * @var array<string>
     */
    public static array $paymentTypes = ['pue', 'ppd'];

    /**
     * Payment methods.
     *
     * @var array<string>
     */
    public static array $paymentMethods = [
        '01', '02', '03', '04', '05', '06', '07', '08', '12', '13', '14', '15',
        '17', '23', '24', '25', '26', '27', '28', '29', '30', '31', '99',
    ];

    /**
     * Invoice statuses.
     *
     * @var array<string>
     */
    public static array $invoiceStatuses = [
        'pending',
        'invoiced',
        'canceled',
        'returned'
    ];

    /**
     * Booted method for model events.
     *
     * @return void
     */
    protected static function booted(): void
    {
        static::creating(function (Bill $bill) {
            $latest = static::query()
                ->whereNotNull('internal_id')
                ->orderByDesc('created_at')
                ->value('internal_id');

            if ($latest && preg_match('/F-(\d+)/', $latest, $matches)) {
                $nextNumber = (int) $matches[1] + 1;
            } else {
                $nextNumber = 1;
            }

            $bill->internal_id = 'F-' . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);
        });
    }

    /**
     * Internal ID (left-padded to 10 digits).
     *
     * @return Attribute
     */
    protected function internalId(): Attribute
    {
        return Attribute::make(
            get: fn($value) => $value ? str_pad($value, 10, '0', STR_PAD_LEFT) : $value,
        );
    }

    /**
     * Concepts.
     *
     * @return BelongsToMany
     */
    public function concepts(): BelongsToMany
    {
        return $this->belongsToMany(Concept::class, 'bill_concept')
            ->withPivot(['concept_id', 'qty', 'description', 'discount', 'amount', 'subtotal', 'tax', 'total', 'um'])
            ->withTimestamps();
    }

    /**
     * Account.
     *
     * @return BelongsTo
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id', 'id');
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
     * Company.
     *
     * @return BelongsTo
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id', 'id');
    }

    /**
     * Causer.
     *
     * @return BelongsTo
     */
    public function causer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'causer_id');
    }

    /**
     * Help desk.
     *
     * @return BelongsTo
     */
    public function helpDesk(): BelongsTo
    {
        return $this->belongsTo(HelpDesk::class, 'help_desk_id', 'id');
    }

    /**
     * Regime.
     *
     * @return BelongsTo
     */
    public function regime(): BelongsTo
    {
        return $this->belongsTo(Regime::class, 'regime_id', 'id');
    }

    /**
     * Status.
     *
     * @return BelongsTo
     */
    public function status(): BelongsTo
    {
        return $this->belongsTo(Status::class, 'status_id', 'id');
    }

    /**
     * History.
     *
     * @return HasMany
     */
    public function history(): HasMany
    {
        return $this->hasMany(BillHistory::class, 'bill_id', 'id');
    }

    /**
     * Payments.
     *
     * @return HasMany
     */
    public function payments(): HasMany
    {
        return $this->hasMany(BillPayment::class, 'bill_id', 'id');
    }

    /**
     * Returns.
     *
     * @return HasMany
     */
    public function returns(): HasMany
    {
        return $this->hasMany(BillReturn::class, 'bill_id', 'id');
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
     * Seller.
     *
     * @return BelongsTo
     */
    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id', 'id');
    }

    /**
     * Commission seller.
     *
     * @return BelongsTo
     */
    public function commissionSeller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'commission_seller_id', 'id');
    }

    /**
     * Latest area statuses (workflow progress).
     *
     * @return HasMany
     */
    public function latestAreaStatuses(): HasMany
    {
        return $this->hasMany(BillAreaStatus::class, 'bill_id', 'id')
            ->whereIn('id', function ($query) {
                $query->select(DB::raw('MAX(id)'))
                    ->from('bill_area_statuses as bas')
                    ->whereColumn('bas.bill_id', 'bill_area_statuses.bill_id')
                    ->groupBy('bas.area_id');
            });
    }

    /**
     * Area statuses (workflow progress).
     *
     * @return HasMany
     */
    public function areaStatuses(): HasMany
    {
        return $this->hasMany(BillAreaStatus::class, 'bill_area_statuses', 'id');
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
}
