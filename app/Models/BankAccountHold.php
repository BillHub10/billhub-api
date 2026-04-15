<?php

namespace App\Models;

use App\Traits\Filterable;
use App\Traits\Sortable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Laravel\Scout\Searchable;

class BankAccountHold extends Model
{
    use Filterable;
    use HasFactory;
    use Searchable;
    use Sortable;
    use HasUuids;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $fillable = [
        'id',
        'bank_account_id',
        'concept',
        'amount',
        'created_at',
        'updated_at'
    ];

    /**
     * Account.
     *
     * @return BelongsTo
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class, 'bank_account_id');
    }
}
