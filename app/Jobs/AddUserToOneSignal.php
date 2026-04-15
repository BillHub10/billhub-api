<?php

namespace App\Jobs;

use App\Models\Invitation;
use App\Models\User;
use App\Support\OneSignal\Client as OneSignal;
use Illuminate\Database\Eloquent\Model;
use OneSignal\Devices;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class AddUserToOneSignal implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * The number of times the job may be attempted.
     *
     * @var int
     */
    public int $tries = 3;

    /**
     * Model.
     *
     * @var Model
     */
    protected Model $user;

    /**
     * User role.
     *
     * @var ?string
     */
    protected ?string $role;

    /**
     * Create a new job instance.
     *
     * @param Model $user
     * @return void
     */
    public function __construct(Model $user)
    {
        $this->onQueue('notifications');
        $this->user = $user;
        $this->role = $this->getRole();
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle(): void
    {
        $response = OneSignal::make()->client()->devices()->add([
            'device_type' => Devices::EMAIL,
            'identifier' => $this->user->email,
            'external_user_id' => $this->user->id,
            'tags' => array_filter([
                'role' => $this->role,
            ]),
        ]);

        $this->user->update([
            'onesignal_id' => $response['id'],
        ]);
    }

    /**
     * Get user role.
     *
     * @return string|null
     */
    protected function getRole(): ?string
    {
        if ($this->user instanceof Invitation) {
            return $this->user->role;
        }

        if ($this->user instanceof User) {
            return $this->user->roles?->pluck('name')?->first() ?? null;
        }

        return null;
    }
}
