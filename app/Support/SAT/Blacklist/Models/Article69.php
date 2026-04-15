<?php

namespace App\Support\SAT\Blacklist\Models;

use App\Support\SAT\Blacklist\Clients\Article69 as Client;
use Illuminate\Database\Eloquent\Model;

class Article69 extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'sat_article_69_list';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'id';

    /**
     * Indicates if the IDs are auto-incrementing.
     *
     * @var bool
     */
    public $incrementing = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'id',
        'index',
        'rfc',
        'name',
        'person_type',
        'status',
        'published_at',
        'state',
        'file_md5',
        'file_updated_at',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    /**
     * The attributes that should be mutated to dates.
     *
     * @var array<string>
     */
    protected array $dates = [
        'published_at',
        'file_updated_at',
        'created_at',
        'updated_at',
    ];

    /**
     * List of available documents.
     *
     * @var string[]
     */
    protected static $documents = [
        'enforceable',
        'finalized',
        'sentenced',
        'unlocatable',
    ];

    /**
     * Map of raw data keys to model attributes
     *
     * @var array<string,string>
     */
    protected static array $fieldMap = [
        'rfc' => 'rfc',
        'razon social' => 'name',
        'tipo persona' => 'person_type',
        'supuesto' => 'status',
        'fecha de primera publicacion' => 'published_at',
        'fechas de primera publicacion' => 'published_at',
        'entidad federativa' => 'state',
    ];

    /**
     * Return article 69 client.
     *
     * @return Client
     */
    public static function client(): Client
    {
        return new Client();
    }
}
