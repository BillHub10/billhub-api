<?php

namespace App\Models\MicroSip;

use Illuminate\Database\Eloquent\Model;

class Database extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'microsip_databases';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'full_path',
        'size_bytes',
        'last_modified_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected $casts = [
        'last_modified_at' => 'datetime',
    ];
}
