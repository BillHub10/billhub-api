<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Filters\API\V1\Bank\BankFilter;
use App\Http\Requests\API\V1\Bank\CreateRequest;
use App\Http\Requests\API\V1\Bank\DeleteRequest;
use App\Http\Requests\API\V1\Bank\GetRequest;
use App\Http\Requests\API\V1\Bank\UpdateRequest;
use App\Http\Resources\API\V1\Bank\BankResource;
use App\Models\Bank;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class BankController extends Controller
{
    /**
     * Get all transactions.
     *
     * @param BankFilter $filter
     * @return AnonymousResourceCollection
     */
    public function index(BankFilter $filter): AnonymousResourceCollection
    {
        $request = $filter->getRequest();
        $all = $request->boolean('all');
        if (! empty($request['query'])) {
            return BankResource::collection(
                Bank::search($request['query'])->paginate($filter->paginate())
            );
        }

        if ($all) {
            return BankResource::collection(Bank::all());
        }

        return BankResource::collection(Bank::filter($filter)->paginate($filter->paginate()));
    }

    /**
     * Get transaction by ID.
     *
     * @param GetRequest $request
     * @return BankResource
     */
    public function get(GetRequest $request): BankResource
    {
        return new BankResource(Bank::find($request['id']));
    }

    /**
     * Creates a transaction.
     *
     * @param CreateRequest $request
     * @return BankResource
     */
    public function store(CreateRequest $request): BankResource
    {
        $company = Bank::create($request->validated());
        return new BankResource($company);
    }

    /**
     * Updates a transaction.
     *
     * @param UpdateRequest $request
     * @return BankResource
     */
    public function update(UpdateRequest $request): BankResource
    {
        $company = Bank::updateOrCreate([
            'id' => $request['id'],
        ], $request->validated());
        return new BankResource($company);
    }

    /**
     * Deletes a transaction.
     *
     * @param DeleteRequest $request
     * @return Response
     */
    public function delete(DeleteRequest $request): Response
    {
        Bank::find($request['id'])->delete();
        return response()->noContent();
    }
}
