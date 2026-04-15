<?php

namespace App\Http\Filters\API\V1\User;

use App\Http\Filters\Filter;
use App\Http\Requests\API\V1\User\IndexRequest;
use Illuminate\Database\Eloquent\Builder;

class UserFilter extends Filter
{
    /**
     * Initialize a new filter instance.
     *
     * @param IndexRequest $request
     * @return void
     */
    public function __construct(IndexRequest $request)
    {
        parent::__construct($request);
    }

    /**
     * Filter the users by the given leader.
     *
     * @param string $leader
     * @return Builder
     */
    public function leader(string $leader): Builder
    {
        return $this->builder->whereHas('helpDesks', function (Builder $query) use ($leader) {
            return $query->where('help_desks.user_id', $leader);
        });
    }

    /**
     * Filter the users by the given roles.
     *
     * @param array $roles
     * @return Builder
     */
    public function roles(array $roles = []): Builder
    {
        return $this->builder->whereHas('roles', function (Builder $query) use ($roles) {
            return $query->whereIn('name', $roles);
        });
    }

    /**
     * Filter the users by the given role.
     *
     * @param string $role
     * @return Builder
     */
    public function role(string $role): Builder
    {
        return $this->builder->whereHas('roles', function (Builder $query) use ($role) {
            return $query->where('name', $role);
        });
    }
}
