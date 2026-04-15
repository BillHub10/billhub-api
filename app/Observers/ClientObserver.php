<?php

namespace App\Observers;

use App\Models\Account;
use App\Models\Client;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Random\RandomException;

class ClientObserver
{
    /**
     * Handle the Client "creating" event.
     *
     * @param Client $client
     * @return void
     * @throws RandomException
     */
    public function creating(Client $client): void
    {
        do {
            $client->client_number = mt_rand(1000000000, 9999999999);
        } while ($client->where('client_number', $client->client_number)->exists());

        if (is_null($client->user_id) && $client->type === 'internal') {
            $user = new User([
                'name' => $client->name,
                'lastname' => $client->lastname,
                'email' => $client->email,
                'password' => '1234567890',
                'internal_id' => generate_unique_id('users', 'internal_id', 7),
            ]);

            $user->saveQuietly();

            $client->user_id = $user->id;
        }
    }

    /**
     * Handle the Client "created" event.
     *
     * @param Client $client
     * @return void
     */
    public function created(Client $client): void
    {
        if ($client->type === 'regular') {
            Account::create([
                'name' => 'Principal',
                'balance' => 0,
                'opened_at' => Carbon::now(),
                'type' => 'regular',
                'client_id' => $client->id,
            ]);
        }
    }

    /**
     * Handle the Client "saving" event.
     *
     * @param Client $client
     * @return void
     */
    public function saving(Client $client): void
    {
        $user = $client->user;
        if ($user) {
            DB::table('users')
                ->where('id', $user->id)
                ->update([
                    'name' => $client->name,
                    'lastname' => $client->lastname,
                    'email' => $client->email,
                    'updated_at' => Carbon::now(),
                ]);
        }
    }

    /**
     * Handle the Client "updating" event.
     *
     * @param Client $client
     * @return void
     */
    public function updating(Client $client): void
    {
        // Check if 'is_active' field is being changed
        if ($client->isDirty('is_active')) {
            // Update the related client's is_active field
            $client->load('company');
            $client->company?->updateQuietly([
                'is_active' => $client->is_active,
            ]);
        }
    }
}
