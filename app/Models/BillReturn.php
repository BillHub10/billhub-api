<?php

namespace App\Models;

use App\Traits\Filterable;
use App\Traits\Sortable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Laravel\Scout\Searchable;

class BillReturn extends Model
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
    protected $table = 'returns';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'amount',
        'type',
        'currency',
        'bank_id',
        'to_external_account_name',
        'to_external_account_id',
        'transfer_type',
        'description',
        'reference',
        'tracking_id',
        'recipient',
        'delivery_type',
        'delivery_address',
        'delivery_schedule',
        'denomination',
        'status',
        'is_dispersion',
        'queued_at',
    ];

    /**
     * Available currencies.
     *
     * @var array|string[]
     */
    public static array $currencies = [
        'MXN',
        'USD',
    ];

    /**
     * Delivery types.
     *
     * @var array|string[]
     */
    public static array $deliveryTypes = [
        'deliver',
        'pick_up',
    ];

    /**
     * Transfer types.
     *
     * @var array|string[]
     */
    public static array $transferTypes = [
        'clabe',
        'debit_card',
        'credit_card',
        'amex',
    ];

    /**
     * Types.
     *
     * @var array|string[]
     */
    public static array $types = [
        'transfer',
        'withdrawal',
        'card_payment',
        'bulk_payment',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'queued_at' => 'datetime',
            'is_dispersion' => 'boolean',
        ];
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
     * Bill.
     *
     * @return BelongsTo
     */
    public function bill(): BelongsTo
    {
        return $this->belongsTo(Bill::class, 'bill_id', 'id');
    }
}
