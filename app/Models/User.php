<?php

namespace App\Models;

use App\Notifications\ResetPassword;
use App\Traits\Filterable;
use App\Traits\OneSignal;
use App\Traits\Sortable;
use App\Traits\SyncFields;
use Exception;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Sanctum\HasApiTokens;
use Laravel\Scout\Searchable;
use Rappasoft\LaravelAuthenticationLog\Traits\AuthenticationLoggable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use AuthenticationLoggable;
    use Filterable;
    use HasApiTokens;
    use HasFactory;
    use HasRoles;
    use HasUuids;
    use Notifiable;
    use OneSignal;
    use Searchable;
    use Sortable;
    use SyncFields;
    use TwoFactorAuthenticatable;
    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'internal_id',
        'name',
        'lastname',
        'email',
        'mobile',
        'password',
        'timezone',
        'image',
        'onesignal_id',
        'is_active',
        'has_delivery_enabled',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Fields to sync with related models.
     *
     * @var array<string, array<int, string>>
     */
    public array $syncs = [
        'client' => ['name', 'lastname', 'email', 'mobile'],
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'image_id' => 'integer',
            'has_delivery_enabled' => 'boolean',
        ];
    }

    /**
     * Get/set the user's first name.
     * Automatically converts to uppercase.
     *
     * @return Attribute
     */
    protected function name(): Attribute
    {
        return Attribute::make(
            get: fn ($v) => $v ? mb_strtoupper($v) : $v,
            set: fn ($v) => $v ? mb_strtoupper($v) : $v,
        );
    }

    /**
     * Get/set the user's last name.
     * Automatically converts to uppercase.
     *
     * @return Attribute
     */
    protected function lastname(): Attribute
    {
        return Attribute::make(
            get: fn ($v) => $v ? mb_strtoupper($v) : $v,
            set: fn ($v) => $v ? mb_strtoupper($v) : $v,
        );
    }

    /**
     * Get/set the user's email.
     * Automatically converts to lowercase.
     *
     * @return Attribute
     */
    protected function email(): Attribute
    {
        return Attribute::make(
            get: fn (string $v) => mb_strtolower($v),
            set: fn (string $v) => mb_strtolower($v),
        );
    }

    /**
     * Get the user's image URL.
     * Handles different storage configurations.
     *
     * @return Attribute
     */
    protected function imageUrl(): Attribute
    {
        return Attribute::make(
            get: function () {
                if (config('filesystems.default') === 'gcs') {
                    return $this->image
                        ? Storage::temporaryUrl($this->image, now()->addMinutes(5))
                        : null;
                }

                return $this->image ? Storage::url($this->image) : null;
            }
        );
    }

    /**
     * Get the user's full name.
     * Combines first and last name.
     *
     * @return Attribute
     */
    protected function fullName(): Attribute
    {
        return Attribute::make(
            get: fn () => trim("{$this->name} {$this->lastname}"),
        );
    }

    /**
     * Set the user's password.
     * Automatically hashes the password.
     *
     * @return Attribute
     */
    protected function password(): Attribute
    {
        return Attribute::make(
            set: fn (string $v) => Hash::make($v),
        );
    }

    /**
     * Assignments.
     *
     * @return BelongsToMany
     */
    public function assignments(): BelongsToMany
    {
        return $this->belongsToMany(Assignment::class, 'assignment_user', 'user_id', 'assignment_id');
    }

    /**
     * User companies.
     *
     * @return BelongsToMany
     */
    public function companies(): BelongsToMany
    {
        return $this->belongsToMany(Company::class, 'user_company', 'user_id', 'company_id');
    }

    /**
     * Get the help desk associated with the user (as leader or promoter).
     *
     * @return BelongsTo|HasOne
     */
    public function helpDesk(): BelongsTo|HasOne
    {
        if ($this->hasOne(HelpDesk::class, 'user_id', 'id')->exists()) {
            return $this->hasOne(HelpDesk::class, 'user_id', 'id');
        }

        return $this->belongsTo(HelpDesk::class, 'help_desk_id', 'id');
    }

    /**
     * Get the help desk associated with the user.
     *
     * @return BelongsToMany
     */
    public function helpDesks(): BelongsToMany
    {
        return $this->belongsToMany(HelpDesk::class, 'help_desk_user', 'user_id', 'help_desk_id');
    }

    /**
     * Get the client associated with the user.
     *
     * @return HasOne
     */
    public function client(): HasOne
    {
        return $this->hasOne(Client::class, 'user_id', 'id');
    }

    /**
     * Get the buyers (children) associated with the user.
     * These are the relations where this user is the seller.
     *
     * @return HasMany
     */
    public function buyers(): HasMany
    {
        return $this->hasMany(Relation::class, 'seller_id')->with('buyer');
    }

    /**
     * Get the seller (parent) associated with the user.
     * Each user can have only ONE seller.
     *
     * @return HasOne
     */
    public function seller(): HasOne
    {
        return $this->hasOne(Relation::class, 'buyer_id')->with('seller');
    }

    /**
     * Get all relations in the downward tree (all buyers recursively).
     *
     * @return Collection Collection of relations
     */
    public function getRelationsTree(): Collection
    {
        $all = collect();

        foreach ($this->buyers as $relation) {
            $all->push($relation);

            if ($relation->buyer_type === User::class) {
                $all = $all->merge($relation->buyer->getRelationsTree());
            }
        }

        return $all;
    }


    /**
     * Get all relations in the upward tree (all sellers recursively).
     *
     * @param Collection|null $visited Collection of already visited seller IDs to prevent cycles
     * @return Collection Collection of relations
     */
    public function getRelationsTreeUp(Collection $visited = null): Collection
    {
        $visited ??= collect();
        $all = collect();

        $relation = $this->seller()->first();
        if (!$relation) {
            return $all;
        }

        if ($visited->contains($relation->seller_id)) {
            return $all;
        }

        $visited->push($relation->seller_id);
        $all->push($relation);

        if ($relation->seller instanceof User) {
            $all = $all->merge($relation->seller->getRelationsTreeUp($visited));
        }

        return $all;
    }

    /**
     * Promoter company accounts
     *
     * @param string|null $companyId
     * @return BelongsToMany
     */
    public function companyAccounts(string $companyId = null): BelongsToMany
    {
        return $this->belongsToMany(
            Account::class,
            'company_promoter_account',
            'user_id',
            'account_id'
        )->when($companyId, function ($query, $companyId) {
            $query->where('company_promoter_account.company_id', $companyId);
        })->with(['bank']);
    }

    /**
     * Get all commissions in the upward tree as a flat array.
     *
     * @param User|string|null $startSeller Optional seller to start from
     * @param Collection|null $visited Collection of already visited seller IDs to prevent cycles
     * @return array Array of commission data
     */
    public function getCommissionsUpFlat(User|string|null $startSeller = null, Collection $visited = null): array
    {
        $visited ??= collect();

        $relation = $this->seller()->first();
        if (!$relation) return [];

        if ($startSeller instanceof User && $relation->seller_id !== $startSeller->id) {
            return [];
        }
        if (is_string($startSeller) && $relation->seller_id !== $startSeller) {
            return [];
        }

        if ($visited->contains($relation->seller_id)) {
            return [];
        }

        $visited->push($relation->seller_id);

        $result = [[
            'seller_id' => $relation->seller_id,
            'base'      => $relation->commission_base,
            'value'     => $relation->commission_value,
            'type'      => $relation->commission_type,
        ]];

        if ($relation->seller instanceof User) {
            $result = array_merge($result, $relation->seller->getCommissionsUpFlat(null, $visited));
        }

        return $result;
    }

    /**
     * Get all commissions in the upward tree as a flat array, ordered by adjusted value.
     *
     * @param User|string|null $startSeller Optional seller to start from
     * @param Collection|null $visited Collection of already visited seller IDs to prevent cycles
     * @return array Array of commission data ordered by adjusted value
     */
    public function getCommissionsUpFlatOrdered(User|string|null $startSeller = null, Collection $visited = null): array
    {
        $commissions = $this->getCommissionsUpFlat($startSeller, $visited ?? collect());

        foreach ($commissions as &$item) {
            $item['adjusted_value'] = $item['base'] === 'total'
                ? (float) $item['value']
                : (float) $item['value'] / 1.16;
        }
        unset($item);

        usort($commissions, fn($a, $b) => $b['adjusted_value'] <=> $a['adjusted_value']);

        return array_map(fn($i) => [
            'seller_id' => $i['seller_id'],
            'base'      => $i['base'],
            'value'     => $i['value'],
            'type'      => $i['type'],
        ], $commissions);
    }

    /**
     * Assign a relation downward to a buyer (client or user).
     * Creates a new relation where this user is the seller.
     *
     * @param Client|User $buyer The buyer to assign the relation to
     * @param string $commissionType The type of commission
     * @param float $commissionValue The value of the commission
     * @param string $commissionBase The base for the commission calculation (default: 'total')
     * @return Relation The created relation
     * @throws Exception If the relation cannot be created due to validation rules
     */
    public function assignRelationDownward(Client|User $buyer, string $commissionType, float $commissionValue, string $commissionBase = 'total'): Relation
    {
        if ($buyer instanceof User) {
            if ($buyer->id === $this->id) {
                throw new Exception('Cannot assign a relation to self.');
            }

            if ($buyer->isAncestorOf($this)) {
                throw new Exception('Cannot assign relation upward or create a cycle.');
            }
        }

        if ($buyer instanceof User && $buyer->seller()->exists()) {
            throw new Exception('This buyer already has a seller assigned.');
        }

        return Relation::create([
            'seller_id'       => $this->id,
            'buyer_id'        => $buyer->id,
            'buyer_type'      => get_class($buyer),
            'commission_type' => $commissionType,
            'commission_value'=> $commissionValue,
            'commission_base' => $commissionBase,
        ]);
    }

    /**
     * Check if this user is an ancestor of the given user.
     * An ancestor is a seller in the upward tree.
     *
     * @param User $user The user to check
     * @return bool True if this user is an ancestor of the given user
     */
    public function isAncestorOf(User $user): bool
    {
        foreach ($this->buyers as $relation) {
            if ($relation->buyer_type === User::class) {
                if ($relation->buyer_id === $user->id) {
                    return true;
                }
                if ($relation->buyer->isAncestorOf($user)) {
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * Route notifications for the OneSignal channel.
     *
     * @param Notification $notification The notification being sent
     * @return mixed The OneSignal identifier or an array with external user IDs
     */
    public function routeNotificationForOneSignal(Notification $notification): mixed
    {
        return $this->onesignal_id ?? ['include_external_user_ids' => $this->id];
    }

    /**
     * Send the password reset notification.
     *
     * @param string $token The password reset token
     * @return void
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPassword($token));
    }
}
