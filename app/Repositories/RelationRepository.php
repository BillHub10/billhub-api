<?php

namespace App\Repositories;

use App\Models\Client;
use App\Models\Relation;
use App\Models\User;

class RelationRepository
{
    /**
     * Get direct relation for a client.
     *
     * @param Client $client
     * @return Relation|null
     */
    public function getDirectRelationForClient(Client $client): ?Relation
    {
        return Relation::where('buyer_id', $client->id)
            ->where('buyer_type', Client::class)
            ->first();
    }

    /**
     * Get direct relation for a user.
     *
     * @param User $user
     * @return Relation|null
     */
    public function getDirectRelationForUser(User $user): ?Relation
    {
        return Relation::where('buyer_id', $user->id)
            ->where('buyer_type', User::class)
            ->first();
    }

    /**
     * Get all the relations of a seller.
     *
     * @param User $seller
     * @return mixed
     */
    public function getRelationsBySeller(User $seller): mixed
    {
        return Relation::where('seller_id', $seller->id)->get();
    }

    /**
     * Get relationships for client.
     *
     * @param Client $client
     * @return mixed
     */
    public function getRelationsForClient(Client $client): mixed
    {
        $relation = Relation::where('buyer_id', $client->id)
            ->where('buyer_type', Client::class)
            ->first();

        if ($relation) {
            return $relation;
        }

        if ($client->user) {
            return Relation::where('buyer_id', $client->user->id)
                ->where('buyer_type', User::class)
                ->first();
        }

        return null;
    }
}
