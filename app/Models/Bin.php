<?php

namespace App\Models;

use App\Traits\Filterable;
use App\Traits\Sortable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Laravel\Scout\Searchable;

class Bin extends Model
{
    use Filterable;
    use HasFactory;
    use Searchable;
    use Sortable;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'bins';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'bin';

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
        'bin',
        'bank_id',
        'bank_name',
    ];

    /**
     * The attributes that are filterable.
     *
     * @var array<int, string>
     */
    protected $filterable = [
        'bin',
        'bank_id',
        'bank_name',
    ];

    /**
     * The attributes that are sortable.
     *
     * @var array
     */
    public array $sortable = [
        'id',
        'bin',
        'bank_id',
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
        return index_name('bins');
    }

    /**
     * Get the indexable data array for the model.
     *
     * @return array
     */
    public function toSearchableArray(): array
    {
        return [
            'bin',
            'bank_id',
            'bank_name',
        ];
    }
}
