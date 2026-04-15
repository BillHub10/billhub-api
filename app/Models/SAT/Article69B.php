<?php

namespace App\Models\SAT;

use App\Models\Company;
use App\Support\SAT\Blacklist\Models\Article69B as Article69BModel;
use App\Support\SAT\Blacklist\Traits\UpdateRecords;
use App\Traits\Filterable;
use App\Traits\Sortable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Laravel\Scout\Searchable;

class Article69B extends Article69BModel
{
    use Filterable;
    use HasUuids;
    use Searchable;
    use SoftDeletes;
    use Sortable;
    use UpdateRecords;

    /**
     * The attributes that are filterable.
     *
     * @var array<int, string>
     */
    protected $filterable = [
        'id',
        'rfc',
        'status',
        'created_at',
        'updated_at',
        'updated_at',
    ];

    /**
     * The attributes that are sortable.
     *
     * @var array<int, string>
     */
    public array $sortable = [
        'id',
        'rfc',
        'name',
        'status',
        'updated_at',
        'created_at',
    ];

    /**
     * Get the name of the index associated with the model.
     *
     * @return string
     */
    public function searchableAs(): string
    {
        return index_name('sat_article69b');
    }

    /**
     * Determine if the model should be searchable.
     *
     * @return bool
     */
    public function shouldBeSearchable(): bool
    {
        return is_null($this->deleted_at);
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
            'rfc' => $this->rfc,
            'status' => $this->status,
            'state' => $this->state,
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

    /**
     * Companies.
     *
     * @return HasMany
     */
    public function companies(): HasMany
    {
        return $this->hasMany(Company::class, 'rfc', 'rfc');
    }
}
