<?php

namespace App\Models;

use App\Traits\Filterable;
use App\Traits\OneSignal;
use App\Traits\Sortable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;
use Illuminate\Notifications\Notification;

class Invitation extends Model
{
    use Filterable;
    use HasFactory;
    use HasUuids;
    use Notifiable;
    use OneSignal;
    use Sortable;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'invitations';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'email',
        'token',
        'role',
        'registered_at',
        'onesignal_id',
    ];

    /**
     * The attributes that are filterable.
     *
     * @var array<int, string>
     */
    protected $filterable = [
        'email',
        'role',
    ];

    /**
     * The attributes that are sortable.
     *
     * @var array<int, string>
     */
    public array $sortable = [
        'id',
        'updated_at',
        'created_at',
    ];

    /**
     * Get/set the invitation's email.
     *
     * @return Attribute
     */
    protected function email(): Attribute
    {
        return Attribute::make(
            get: fn (string $value) => mb_strtolower($value),
            set: fn (string $value) => mb_strtolower($value),
        );
    }

    /**
     * Generate invitation token.
     *
     * @return void
     */
    public function generateInvitationToken(): void
    {
        $this->token = substr(md5(rand(0, 9) . $this->email . time()), 0, 32);
    }

    /**
     * Route notifications for OneSignal channel.
     *
     * @param Notification $notification
     * @return  mixed
     */
    public function routeNotificationForOneSignal(Notification $notification): mixed
    {
        if (! is_null($this->onesignal_id)) {
            return $this->onesignal_id;
        }

        return ['include_external_user_ids' => $this->id];
    }
}
