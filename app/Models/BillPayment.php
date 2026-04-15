<?php

namespace App\Models;

use App\Traits\Filterable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class BillPayment extends Model
{
    use Filterable;
    use HasFactory;
    use HasUuids;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'bill_payments';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'bill_id',
        'tracking_id',
        'reference',
        'amount',
        'type',
        'file_path',
        'file_name',
        'file_type',
        'file_ext',
        'file_size',
        'hash_driver',
        'hash',
    ];

    /**
     * Get the attachment's url.
     *
     * @return Attribute
     */
    protected function url(): Attribute
    {
        return Attribute::make(
            get: function ($value) {
                if (config('filesystems.default') === 'gcs') {
                    return !is_null($this->file_path) ? Storage::temporaryUrl($this->file_path, now()->addMinutes(5)) : null;
                }

                return !is_null($this->file_path) ? Storage::url($this->file_path) : null;
            }
        );
    }

    /**
     * Bill's company.
     *
     * @return BelongsTo
     */
    public function bill(): BelongsTo
    {
        return $this->belongsTo(Bill::class, 'bill_id', 'id');
    }
}
