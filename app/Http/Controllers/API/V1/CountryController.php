<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Filters\API\V1\Country\CountryFilter;
use App\Http\Resources\API\V1\Country\CountryResource;
use App\Http\Resources\API\V1\State\StateResource;
use App\Models\Country;
use App\Models\State;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CountryController extends Controller
{
    /**
     * Get all countries.
     *
     * @param CountryFilter $filter
     * @return AnonymousResourceCollection
     */
    public function index(CountryFilter $filter): AnonymousResourceCollection
    {
        return CountryResource::collection(
            Country::filter($filter)->get()
        );
    }

    /**
     * Country states.
     *
     * @param Request $request
     * @return AnonymousResourceCollection
     */
    public function states(Request $request): AnonymousResourceCollection
    {
        return StateResource::collection(State::where('country_id', $request['id'])->get());
    }
}
