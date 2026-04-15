<?php

namespace App\Models;

use App\Traits\Filterable;
use App\Traits\Sortable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Laravel\Scout\Searchable;

class TaxSituationCertificate extends Model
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
    protected $table = 'tax_situation_certificates';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'company_id',
        'document_id',
        'id_cif',
        'rfc',
        'name',
        'trade_name',
        'legal_entity_type',
        'start_date',
        'status',
        'last_updated_date',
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
        'reviewed_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected $casts = [
        'reviewed_at' => 'datetime',
    ];

    /**
     * Get the company associated with the opinion.
     *
     * @return BelongsTo
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id', 'id');
    }

    /**
     * Get the document associated with the opinion.
     *
     * @return BelongsTo
     */
    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'document_id', 'id');
    }
}
