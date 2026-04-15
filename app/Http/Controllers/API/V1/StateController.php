<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Filters\API\V1\State\StateFilter;
use App\Http\Resources\API\V1\City\CityResource;
use App\Http\Resources\API\V1\State\StateResource;
use App\Models\City;
use App\Models\State;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class StateController extends Controller
{
    /**
     * Get all states.
     *
     * @param StateFilter $filter
     * @return AnonymousResourceCollection
     */
    public function index(StateFilter $filter): AnonymousResourceCollection
    {
        return StateResource::collection(
            State::filter($filter)->get()
        );
    }

    /**
     * State cities.
     *
     * @param Request $request
     * @return AnonymousResourceCollection
     */
    public function cities(Request $request): AnonymousResourceCollection
    {
        return CityResource::collection(City::where('state_id', $request['id'])->get());
    }
}
