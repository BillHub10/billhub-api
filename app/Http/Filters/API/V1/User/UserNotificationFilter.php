<?php

namespace App\Http\Filters\API\V1\User;

use App\Http\Filters\Filter;
use App\Http\Requests\API\V1\User\GetRequest;
use Illuminate\Database\Eloquent\Builder;

class UserNotificationFilter extends Filter
{
    /**
     * Initialize a new filter instance.
     *
     * @param GetRequest $request
     * @return void
     */
    public function __construct(GetRequest $request)
    {
        parent::__construct($request);
    }

    /**
     * Get unread notifications.
     *
     * @return Builder
     */
    public function unread(): Builder
    {
        return $this->builder->whereNull('read_at');
    }
}
