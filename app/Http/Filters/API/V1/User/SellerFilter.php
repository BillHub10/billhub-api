<?php

namespace App\Http\Filters\API\V1\User;

use App\Http\Filters\Filter;
use App\Http\Requests\API\V1\User\GetRequest;
use Illuminate\Database\Eloquent\Builder;

class SellerFilter extends Filter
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
}
