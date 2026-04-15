<?php

namespace App\Models;

use App\Traits\Filterable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Fee extends Model
{
    use Filterable;
    use HasFactory;
    use HasUuids;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'fees';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'template_id',
        'type',
        'value',
        'commissioner_account_id',
    ];

    /**
     * The attributes that are filterable.
     *
     * @var array<int, string>
     */
    protected $filterable = [
        'template_id',
        'type',
        'commissioner_account_id',
    ];

    /**
     * Fee types.
     *
     * @var array|string[]
     */
    public static array $types = [
        'total',
        'subtotal',
    ];

    /**
     * Get the promoter (Client) associated with this fee.
     *
     * @return BelongsToMany
     */
    public function promoter(): BelongsToMany
    {
        return $this->belongsToMany(Client::class, 'fee_promoter', 'fee_id', 'client_id');
    }

    /**
     * Get/set the fee type.
     *
     * @return Attribute
     */
    protected function type(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value ? mb_strtolower($value) : $value,
            set: fn ($value) => $value ? mb_strtolower($value) : $value,
        );
    }

    /**
     * Fee templates.
     *
     * @return BelongsToMany
     */
    public function templates(): BelongsToMany
    {
        return $this->belongsToMany(Template::class, 'fee_template', 'fee_id', 'template_id');
    }

    /**
     * Commissioner.
     *
     * @return BelongsTo
     */
    public function commissionerAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'commissioner_account_id', 'id');
    }
}
