<?php

namespace App\Models;

use App\Traits\Filterable;
use App\Traits\Sortable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Laravel\Scout\Searchable;

class Template extends Model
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
    protected $table = 'templates';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'account_id',
        'name',
    ];

    /**
     * The attributes that are filterable.
     *
     * @var array<int, string>
     */
    protected $filterable = [
        'account_id',
    ];

    /**
     * The attributes that are sortable.
     *
     * @var array<int, string>
     */
    public array $sortable = [
        'id',
        'updated_at',
        'created_at',
    ];

    /**
     * Get/set the template name.
     *
     * @return Attribute
     */
    protected function name(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value ? mb_strtoupper($value) : $value,
            set: fn ($value) => $value ? mb_strtoupper($value) : $value,
        );
    }

    /**
     * Get/set the template description.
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
     * Fee template account.
     *
     * @return BelongsTo
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id', 'id');
    }

    /**
     * Template fees.
     *
     * @return BelongsToMany
     */
    public function fees(): BelongsToMany
    {
        return $this->belongsToMany(Fee::class, 'fee_template', 'template_id', 'fee_id');
    }

    /**
     * Get the name of the index associated with the model.
     *
     * @return string
     */
    public function searchableAs(): string
    {
        return index_name('templates');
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
            'account.client.client_number' => $this->account?->client?->client_number ?? null,
            'account.client.account.account_number' => $this->account?->account_number ?? null,
            'account.client.name' => $this->account?->client?->name ?? null,
            'account.client.lastname' => $this->account?->client?->lastname ?? null,
            'account.client.mobile' => $this->account?->client?->mobile ?? null,
            'account.client.user.email' => $this->account?->client?->user?->name ?? null,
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
