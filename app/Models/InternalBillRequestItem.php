<?php

namespace App\Models;

use App\Traits\Filterable;
use App\Traits\Sortable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Str;
use Laravel\Scout\Searchable;

class InternalBillRequestItem extends Model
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
    protected $table = 'internal_bill_request_items';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'internal_bill_request_id',
        'company_id',
        'amount',
        'status',
        'assigned_user_id',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
        ];
    }

    /**
     * Parent request.
     *
     * @return BelongsTo
     */
    public function request(): BelongsTo
    {
        return $this->belongsTo(InternalBillRequest::class, 'internal_bill_request_id', 'id');
    }

    /**
     * Company providing the funds.
     *
     * @return BelongsTo
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Assigned verifier.
     *
     * @return BelongsTo
     */
    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id', 'id');
    }

    /**
     * Polymorphic payments uploaded by the verifier.
     *
     * @return MorphMany
     */
    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable');
    }

    /**
     * Logs for auditing actions on this item.
     *
     * @return HasMany
     */
    public function logs(): HasMany
    {
        return $this->hasMany(InternalBillRequestItemLog::class, 'item_id', 'id');
    }

    /**
     * Update item status and create an audit log.
     *
     * @param string $newStatus
     * @param string|null $userId
     * @return void
     */
    public function markStatus(string $newStatus, ?string $userId = null): void
    {
        $oldStatus = $this->status;

        $this->update([
            'status' => $newStatus,
        ]);

        $this->logs()->create([
            'action'    => 'status_change',
            'old_status'=> $oldStatus,
            'new_status'=> $newStatus,
            'user_id'   => $userId,
        ]);
    }

    /**
     * Assign this item to a user and create an audit log.
     *
     * @param User $user
     * @return void
     */
    public function assignTo(User $user): void
    {
        $oldUser = $this->assigned_user_id;

        $this->update([
            'assigned_user_id' => $user->id,
        ]);

        $this->logs()->create([
            'action'   => 'assigned',
            'old_value'=> $oldUser,
            'new_value'=> $user->id,
            'user_id'  => $user->id,
        ]);
    }

    /**
     * Get the name of the index associated with the model.
     *
     * @return string
     */
    public function searchableAs(): string
    {
        return index_name('internal_bill_request_items');
    }

    /**
     * Get the indexable data array for the model.
     * Important: do NOT return large arrays.
     *
     * @return array<string, mixed>
     */
    public function toSearchableArray(): array
    {
        return [
            'id'         => $this->id,
            'request_id' => $this->internal_bill_request_id,
            'company_id' => $this->company_id,
            'status'     => $this->status,
        ];
    }

    /**
     * Get the value used to index the model (Scout).
     *
     * @return string
     */
    public function getScoutKey(): string
    {
        return (string) $this->id;
    }

    /**
     * Get the key name used in Scout indexing.
     *
     * @return string
     */
    public function getScoutKeyName(): string
    {
        return 'id';
    }

    /**
     * Create an InternalBill associated with this item.
     *
     * @return InternalBill
     */
    public function createInternalBill(): InternalBill
    {
        return InternalBill::create([
            'issuer_company_id'    => $this->company_id,
            'receiver_company_id'  => null,
            'amount'               => $this->amount,
            'internal_id'          => $this->request->id,
            'status'               => 'pending',
            'billing_status'       => 'pending',
            'type'                 => 'package',
        ]);
    }
}
