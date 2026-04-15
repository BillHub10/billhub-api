<?php

namespace App\Models;

use App\Traits\Filterable;
use App\Traits\Sortable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Storage;
use Laravel\Scout\Searchable;

class Payment extends Model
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
    protected $table = 'payments';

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
        'payable_id',
        'payable_type',
        'tracking_key',
        'bank_id',
        'reference',
        'type',
        'amount',
        'status',
        'file_path',
        'file_name',
        'file_type',
        'file_size',
        'hash_driver',
        'hash',
    ];

    /**
     * The attributes that are filterable.
     *
     * @var array<int, string>
     */
    protected $filterable = [
        'id',
        'payable_id',
        'payable_type',
        'tracking_id',
        'reference',
        'type',
        'amount',
        'file_name',
        'file_path',
        'file_type',
        'file_size',
        'hash_driver',
        'hash',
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
        'payable_id',
        'payable_type',
        'tracking_id',
        'reference',
        'type',
        'amount',
        'file_name',
        'file_path',
        'created_at',
        'updated_at',
    ];

    /**
     * Get the attachment's url.
     *
     * @return Attribute
     */
    protected function url(): Attribute
    {
        return Attribute::make(
            get: function () {
                if (config('filesystems.default') === 'gcs') {
                    return !is_null($this->file_path) ? Storage::temporaryUrl($this->file_path, now()->addMinutes(5)) : null;
                }

                return !is_null($this->file_path) ? Storage::url($this->file_path) : null;
            }
        );
    }

    /**
     * Get the parent model that this payment belongs to (polymorphic).
     *
     * @return MorphTo
     */
    public function payable(): MorphTo
    {
        return $this->morphTo();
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
     * Get the name of the index associated with the model.
     *
     * @return string
     */
    public function searchableAs(): string
    {
        return index_name('payments');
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
            'payable_id' => $this->payable_id,
            'payable_type' => $this->payable_type,
            'tracking_id' => $this->tracking_id,
            'reference' => $this->reference,
            'type' => $this->type,
            'amount' => $this->amount,
            'file_path' => $this->file_path,
            'file_name' => $this->file_name,
            'file_type' => $this->file_type,
            'file_size' => $this->file_size,
            'hash_driver' => $this->hash_driver,
            'hash' => $this->hash,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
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
