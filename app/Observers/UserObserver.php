<?php

namespace App\Observers;

use App\Models\Client;
use App\Models\User;
use Random\RandomException;

class UserObserver
{
    /**
     * Handle the User "created" event.
     *
     * @param User $user
     * @return void
     * @throws RandomException
     */
    public function creating(User $user): void
    {
        $user->internal_id = generate_unique_id('users', 'internal_id', 7);
    }

    /**
     * Handle the User "created" event.
     *
     * @param User $user
     * @return void
     */
    public function created(User $user): void
    {
        $user->toOneSignal();
        Client::create([
            'user_id' => $user->id,
            'name' => $user->name,
            'lastname' => $user->lastname,
            'email' => $user->email,
            'type' => 'regular',
        ]);
    }
}
