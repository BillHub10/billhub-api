<?php

namespace App\Models;

use App\Traits\Filterable;
use App\Traits\Sortable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Casts\Attribute;

class BankAccountCheckbook extends Model
{
    use Filterable;
    use HasFactory;
    use HasUuids;
    use Sortable;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'bank_account_checkbooks';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int,string>
     */
    protected $fillable = [
        'bank_account_id',
        'name',
        'check_start',
        'check_end',
        'is_active',
        'issued_at',
    ];

    /**
     * The attributes that are filterable.
     *
     * @var array<int,string>
     */
    protected array $filterable = [
        'id',
        'name',
        'check_start',
        'check_end',
        'is_active',
        'issued_at',
    ];

    /**
     * The attributes that are sortable.
     *
     * @var array<int,string>
     */
    public array $sortable = [
        'id',
        'name',
        'check_start',
        'check_end',
        'issued_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string,string>
     */
    protected function casts(): array
    {
        return [
            'check_start' => 'integer',
            'check_end' => 'integer',
            'is_active' => 'boolean',
            'issued_at' => 'date',
        ];
    }

    /**
     * Bank account.
     */
    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class, 'bank_account_id', 'id');
    }

    /**
     * Total checks in this checkbook.
     */
    protected function totalChecks(): Attribute
    {
        return Attribute::make(
            get: fn () => ($this->check_end - $this->check_start) + 1
        );
    }
}
