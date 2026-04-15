<?php

namespace App\Models\MicroSip;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class User extends Model
{
    use HasFactory;

    /**
     * The connection name for the model.
     *
     * @var string|null
     */
    protected $connection = 'microsip_config';

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'USUARIOS';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'USUARIO_ID';
}
