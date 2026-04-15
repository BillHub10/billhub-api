<?php

namespace App\Models;

use App\Traits\Filterable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Laravel\Scout\Searchable;

class CashProvider extends Model
{
    use Filterable;
    use HasFactory;
    use HasUuids;
    use Searchable;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'cash_providers';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'contact_name',
        'phone',
        'email',
        'address',
        'delivery_times',
        'bank_accounts',
        'is_active',
    ];

    /**
     * Casts
     *
     * @var array<string,string>
     */
    protected $casts = [
        'delivery_times' => 'array',
        'bank_accounts' => 'array',
        'is_active' => 'boolean',
    ];

    /**
     * Companies.
     *
     * @return BelongsToMany
     */
    public function companies(): BelongsToMany
    {
        return $this->belongsToMany(
            Company::class,
            'cash_provider_company',
            'cash_provider_id',
            'company_id'
        );
    }
}
