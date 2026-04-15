<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Filters\API\V1\CashProvider\CashProviderFilter;
use App\Http\Requests\API\V1\CashProvider\CreateRequest;
use App\Http\Requests\API\V1\CashProvider\DeleteRequest;
use App\Http\Requests\API\V1\CashProvider\GetRequest;
use App\Http\Requests\API\V1\CashProvider\UpdateRequest;
use App\Http\Resources\API\V1\CashProvider\CashProviderResource;
use App\Http\Resources\API\V1\Company\CompanyResource;
use App\Models\CashProvider;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class CashProviderController extends Controller
{
    /**
     * Get all providers.
     *
     * @param CashProviderFilter $filter
     * @return AnonymousResourceCollection
     */
    public function index(CashProviderFilter $filter): AnonymousResourceCollection
    {
        $request = $filter->getRequest();
        if (! empty($request['query'])) {
            return CashProviderResource::collection(
                CashProvider::search($request['query'])->query(function (Builder $builder) use ($request, $filter) {
                    return CashProviderFilter::make($request)
                        ->apply($builder);
                })->paginate($filter->paginate())
            );
        }
        return CashProviderResource::collection(
            CashProvider::filter($filter)->paginate($filter->paginate())
        );
    }

    /**
     * Get provider by ID.
     */
    public function get(GetRequest $request, $id): CashProviderResource
    {
        return new CashProviderResource(
            CashProvider::with(['companies'])->find($id)
        );
    }

    /**
     * Creates a provider.
     */
    public function store(CreateRequest $request): CashProviderResource
    {
        $provider = CashProvider::create($request->validated());

        if ($request->has('companies')) {
            $provider->companies()->sync($request->companies);
        }

        return new CashProviderResource($provider->load('companies'));
    }

    /**
     * Updates a provider.
     */
    public function update(UpdateRequest $request): CashProviderResource
    {
        $provider = CashProvider::updateOrCreate(
            ['id' => $request['id']],
            $request->validated()
        );

        if ($request->has('companies')) {
            $provider->companies()->sync($request->companies);
        }

        return new CashProviderResource($provider->load('companies'));
    }

    /**
     * Deletes a provider.
     */
    public function delete(DeleteRequest $request): Response
    {
        $provider = CashProvider::find($request['id']);

        $provider->delete();

        return response()->noContent();
    }

    /**
     * Companies.
     *
     * @param GetRequest $provider
     * @param string $id
     * @return AnonymousResourceCollection
     */
    public function companies(GetRequest $provider, string $id): AnonymousResourceCollection
    {
        $provider = CashProvider::find($id);
        return CompanyResource::collection(
            $provider->companies()
                ->with([
                    'bankAccounts.holds',
                    'users' => function ($query) {
                        $query->role('verification.staff');
                    },
                    'internalBillRequestItems',
                ])
                ->get()
        );
    }
}
