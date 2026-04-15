<?php

namespace App\Models;

use App\Traits\Filterable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Storage;

class Document extends Model
{
    use Filterable;
    use HasFactory;
    use HasUuids;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'documents';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'documentable_type',
        'documentable_id',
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
     * Document types.
     *
     * @var array|string[]
     */
    public static array $types = [
        '32d',
        'csf',
        'id',
        'power_of_attorney',
        'articles_of_incorporation',
        'proof_of_address',

        // Bank account
        'bank_account_cover',

        // Representatives
        'primary_representative_id',
        'secondary_representative_id',

        // Banking / SAT extras
        'digital_signature',

        // SAT extras
        '32d_clarification_letter',
        'sat_impugnation_acknowledgment',
        'sat_impugnation_response',
        'sat_payment_receipt',
        'sat_payment_complement',
        'sat_fine_payment',
        'sat_fine_acknowledgment',
        'sat_tax_payment',
    ];

    /**
     * CSF status suspended code.
     */
    public const CSF_STATUS_SUSPENDED = 'csf_status_suspended';

    /**
     * CSF status liquidation started code.
     */
    public const CSF_STATUS_LIQUIDATION_STARTED = 'csf_status_liquidation_started';

    /**
     * CSF status liquidated code.
     */
    public const CSF_STATUS_LIQUIDATED = 'csf_status_liquidated';

    /**
     * 32D positive (2 - 6 months older).
     */
    public const OPINION_POSITIVE_2_TO_6_MONTHS = 'opinion_positive_2_to_6_months';

    /**
     * 32D negative (1 - 3 months older).
     */
    public const OPINION_NEGATIVE_1_TO_3_MONTHS = 'opinion_negative_1_to_3_months';

    /**
     * 32D positive (>= 7 months older).
     */
    public const OPINION_NEGATIVE_7_OR_MORE_MONTHS = 'opinion_negative_7_or_more_months';

    /**
     * Get the document's full path.
     *
     * @return Attribute
     */
    protected function fullPath(): Attribute
    {
        return Attribute::make(
            get: function ($value) {
                return Storage::path($this->file_path);
            }
        );
    }

    /**
     * Get the document's url.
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
     * Document's company.
     *
     * @return BelongsTo
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id', 'id');
    }

    /**
     * Polymorphic owner of the document.
     *
     * @return MorphTo
     */
    public function documentable(): MorphTo
    {
        return $this->morphTo();
    }
}
