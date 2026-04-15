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
use Illuminate\Support\Arr;
use Laravel\Scout\Searchable;

class BankTransaction extends Model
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
    protected $table = 'bank_transactions';

    /**
     * Disable timestamps.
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
        'bank_id',
        'date',
        'time',
        'type',
        'amount',
        'balance',
        'description',
        'reference',
        'account_number',
        'beneficiary_name',
        'beneficiary_account',
        'tracking_key',
        'raw_data',
        'checksum',
        'is_return',
        'transaction_created_at',
        'created_at',
        'updated_at',
    ];

    /**
     * The attributes that are filterable.
     *
     * @var array<int, string>
     */
    protected array $filterable = [
        'bank_id',
        'date',
        'hour',
        'type',
        'amount',
        'balance',
        'description',
        'reference',
        'account_number',
        'beneficiary_name',
        'beneficiary_account',
        'tracking_key',
    ];

    /**
     * The attributes that are sortable.
     *
     * @var array
     */
    public array $sortable = [
        'date',
        'hour',
        'amount',
        'balance',
        'description',
        'reference',
        'account_number',
        'beneficiary_name',
        'beneficiary_account',
        'created_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'amount' => 'decimal:2',
            'balance' => 'decimal:2',
            'raw_data' => 'array',
            'transaction_created_at' => 'datetime',
            'is_return' => 'boolean',
        ];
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
     * BankAccount relationship.
     *
     * @return BelongsTo
     */
    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class, 'account_number', 'account_number');
    }

    /**
     * Format account number with leading zeros.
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
     * Format beneficiary name to uppercase.
     *
     * @return Attribute
     */
    protected function beneficiaryName(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value ? mb_strtoupper($value) : $value,
            set: fn ($value) => $value ? mb_strtoupper($value) : $value,
        );
    }

    /**
     * Format description to uppercase.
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
     * Scope for credit only.
     *
     * @param Builder $query
     * @return Builder
     */
    public function scopeCredit(Builder $query): Builder
    {
        return $query->where('type', 'credit');
    }

    /**
     * Scope for debit only.
     *
     * @param Builder $query
     * @return Builder
     */
    public function scopeDebit(Builder $query): Builder
    {
        return $query->where('type', 'debit');
    }

    /**
     * Get the name of the index associated with the model.
     *
     * @return string
     */
    public function searchableAs(): string
    {
        return index_name('bank_transactions');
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
            'bank_id' => $this->bank_id,
            'date' => $this->date?->toDateString(),
            'type' => $this->type,
            'amount' => $this->amount,
            'balance' => $this->balance,
            'description' => $this->description,
            'reference' => $this->reference,
            'account_number' => $this->account_number,
            'beneficiary_name' => $this->beneficiary_name,
            'beneficiary_account' => $this->beneficiary_account,
            'tracking_key' => $this->tracking_key,
            'bank_code' => $this->bank_id,
            'bank_name' => $this->bank?->display_name,
            'search_text' => $this->getSearchText(),
        ];
    }

    /**
     * Generate searchable text for full-text search.
     *
     * @return string
     */
    protected function getSearchText(): string
    {
        return implode(' ', array_filter([
            $this->description,
            $this->reference,
            $this->account_number,
            $this->beneficiary_name,
            $this->beneficiary_account,
            $this->tracking_key,
            $this->bank_id,
            $this->bank?->name,
        ]));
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
     * Generate checksums to avoid duplicates.
     *
     * @param BankTransaction|array $data
     * @return string
     */
    public static function generateChecksum(BankTransaction|array $data): string
    {
        if ($data instanceof BankTransaction) {
            $data = $data->toArray();
        }

        return md5(implode('|', [
            Arr::get($data, 'bank_id'),
            Arr::get($data, 'date'),
            Arr::get($data, 'amount'),
            Arr::get($data, 'description'),
            Arr::get($data, 'reference'),
        ]));
    }
}
