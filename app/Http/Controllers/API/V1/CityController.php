<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Filters\API\V1\City\CityFilter;
use App\Http\Resources\API\V1\City\CityResource;
use App\Models\City;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CityController extends Controller
{
    /**
     * Get all cities.
     *
     * @param CityFilter $filter
     * @return AnonymousResourceCollection
     */
    public function index(CityFilter $filter): AnonymousResourceCollection
    {
        return CityResource::collection(
            City::filter($filter)->paginate($filter->paginate())
        );
    }
}
