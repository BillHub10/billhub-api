<?php

namespace App\Http\Filters\API\V1\Notification;

use App\Http\Filters\Filter;
use App\Http\Requests\API\V1\Notification\IndexRequest;
use Illuminate\Database\Eloquent\Builder;

class NotificationFilter extends Filter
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
     * Get unread notifications.
     *
     * @return Builder
     */
    public function unread(): Builder
    {
        return $this->builder->whereNull('read_at');
    }
}
