<?php

namespace App\Support\SAT\Blacklist\Models;

use  App\Support\SAT\Blacklist\Clients\Article69B as Client;
use Illuminate\Database\Eloquent\Model;

class Article69B extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'sat_article_69b_list';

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
        'status',
        'file_md5',
        'file_updated_at',
        'sat_presumption_office',
        'sat_presumption_published_at',
        'dof_presumption_office',
        'dof_presumption_published_at',
        'sat_disproved_office',
        'sat_disproved_published_at',
        'dof_disproved_office',
        'dof_disproved_published_at',
        'sat_definitive_office',
        'sat_definitive_published_at',
        'dof_definitive_office',
        'dof_definitive_published_at',
        'sat_favorable_judgment_office',
        'sat_favorable_judgment_published_at',
        'dof_favorable_judgment_office',
        'dof_favorable_judgment_published_at',
        'created_at',
        'updated_at',
        'deleted_at'
    ];

    /**
     * The attributes that should be mutated to dates.
     *
     * @var array<string>
     */
    protected array $dates = [
        'sat_presumption_published_at',
        'dof_presumption_published_at',
        'sat_disproved_published_at',
        'dof_disproved_published_at',
        'sat_definitive_published_at',
        'dof_definitive_published_at',
        'sat_favorable_judgment_published_at',
        'dof_favorable_judgment_published_at',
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
        'alleged',
        'cleared',
        'favorableSentences',
        'full',
    ];

    /**
     * Map of raw data keys to model attributes
     *
     * @var array<string,string>
     */
    protected static array $fieldMap = [
        'no'                                                                     => 'index',
        'rfc'                                                                    => 'rfc',
        'nombre del contribuyente'                                               => 'name',
        'situacion del contribuyente'                                            => 'status',
        'numero y fecha de oficio global de presuncion sat'                      => 'sat_presumption_office',
        'publicacion pagina sat presuntos'                                       => 'sat_presumption_published_at',
        'numero y fecha de oficio global de presuncion dof'                      => 'dof_presumption_office',
        'publicacion dof presuntos'                                              => 'dof_presumption_published_at',
        'numero y fecha de oficio global de contribuyentes que desvirtuaron sat' => 'sat_disproved_office',
        'publicacion pagina sat desvirtuados'                                    => 'sat_disproved_published_at',
        'numero y fecha de oficio global de contribuyentes que desvirtuaron dof' => 'dof_disproved_office',
        'publicacion dof desvirtuados'                                           => 'dof_disproved_published_at',
        'numero y fecha de oficio global de definitivos sat'                     => 'sat_definitive_office',
        'publicacion pagina sat definitivos'                                     => 'sat_definitive_published_at',
        'numero y fecha de oficio global de definitivos dof'                     => 'dof_definitive_office',
        'publicacion dof definitivos'                                            => 'dof_definitive_published_at',
        'numero y fecha de oficio global de sentencia favorable sat'             => 'sat_favorable_judgment_office',
        'publicacion pagina sat sentencia favorable'                             => 'sat_favorable_judgment_published_at',
        'numero y fecha de oficio global de sentencia favorable dof'             => 'dof_favorable_judgment_office',
        'publicacion dof sentencia favorable'                                    => 'dof_favorable_judgment_published_at',
    ];

    /**
     * Return article 69B client.
     *
     * @return Client
     */
    public static function client(): Client
    {
        return new Client();
    }
}
