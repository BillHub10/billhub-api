<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Filters\API\V1\DailySalesTotal\DailySalesTotalFilter;
use App\Http\Resources\API\V1\DailySalesTotal\DailySalesTotalResource;
use App\Models\DailySalesTotal;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class DailySalesTotalController extends Controller
{
    /**
     * Display a listing of daily sales totals.
     *
     * @param  DailySalesTotalFilter  $filter
     * @return AnonymousResourceCollection
     */
    public function index(DailySalesTotalFilter $filter): AnonymousResourceCollection
    {
        return DailySalesTotalResource::collection(
            DailySalesTotal::filter($filter)
                ->with('company')
                ->orderBy('date', 'desc')
                ->paginate($filter->paginate())
        );
    }
}
