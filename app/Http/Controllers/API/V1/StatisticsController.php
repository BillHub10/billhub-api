<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Filters\API\V1\Bill\BillFilter;
use App\Http\Filters\API\V1\Client\ClientFilter;
use App\Http\Filters\API\V1\Company\CompanyFilter;
use App\Http\Filters\API\V1\User\UserFilter;
use App\Models\Bill;
use App\Models\Client;
use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

class StatisticsController extends Controller
{
    /**
     * Bills count.
     *
     * @param BillFilter $filter
     * @return JsonResponse
     */
    public function billsCount(BillFilter $filter): JsonResponse
    {
        $request = $filter->getRequest();
        if (! empty($request['query'])) {
            return response()->json([
                'count' => Bill::search($request['query'])->query(function (Builder $builder) use ($request) {
                    return BillFilter::make($request)
                        ->apply($builder);
                })->count()
            ]);
        }

        return response()->json([
            'count' => Bill::filter($filter)->count()
        ]);
    }

    /**
     * Clients count.
     *
     * @param ClientFilter $filter
     * @return JsonResponse
     */
    public function clientsCount(ClientFilter $filter): JsonResponse
    {
        $request = $filter->getRequest();
        if (! empty($request['query'])) {
            return response()->json([
                'count' => Client::search($request['query'])->query(function (Builder $builder) use ($request) {
                    return ClientFilter::make($request)
                        ->apply($builder);
                })->count()
            ]);
        }

        return response()->json([
            'count' => Client::filter($filter)->count()
        ]);
    }

    /**
     * Companies count.
     *
     * @param CompanyFilter $filter
     * @return JsonResponse
     */
    public function companiesCount(CompanyFilter $filter): JsonResponse
    {
        $request = $filter->getRequest();
        if (! empty($request['query'])) {
            return response()->json([
                'count' => Company::search($request['query'])->query(function (Builder $builder) use ($request) {
                    return CompanyFilter::make($request)
                        ->apply($builder);
                })->count()
            ]);
        }

        return response()->json([
            'count' => Company::filter($filter)->count()
        ]);
    }

    /**
     * Users count.
     *
     * @param UserFilter $filter
     * @return JsonResponse
     */
    public function usersCount(UserFilter $filter): JsonResponse
    {
        $request = $filter->getRequest();
        if (! empty($request['query'])) {
            return response()->json([
                'count' => User::search($request['query'])->query(function (Builder $builder) use ($request) {
                    return UserFilter::make($request)
                        ->apply($builder);
                })->count()
            ]);
        }

        return response()->json([
            'count' => User::filter($filter)->count()
        ]);
    }
}
