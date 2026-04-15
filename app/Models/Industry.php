<?php

namespace App\Models;

use App\Traits\Filterable;
use App\Traits\Sortable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Laravel\Scout\Searchable;

class Industry extends Model
{
    use Filterable;
    use HasFactory;
    use HasUuids;
    use Searchable;
    use Sortable;

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'id';

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'industries';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'description',
        'credit',
        'type',
    ];

    /**
     * Industry types.
     *
     * @var array
     */
    public static array $types = [
        'industrial',
        'commercial',
        'services',
    ];

    /**
     * Credit cycles.
     *
     * @return HasMany
     */
    public function creditCycles(): HasMany
    {
        return $this->hasMany(IndustryCreditCycle::class, 'industry_id', 'id');
    }

    /**
     * Concepts.
     *
     * @return BelongsToMany
     */
    public function concepts(): BelongsToMany
    {
        return $this->belongsToMany(Concept::class, 'concept_industry', 'concept_id', 'industry_id');
    }

    /**
     * Companies.
     *
     * @return HasMany
     */
    public function companies(): HasMany
    {
        return $this->hasMany(Company::class, 'industry_id', 'id');
    }

    /**
     * Get the name of the index associated with the model.
     *
     * @return string
     */
    public function searchableAs(): string
    {
        return index_name('industries');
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
            'name' => $this->name,
            'description' => $this->description,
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
