<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Filters\API\V1\BankAccountCheckbook\BankAccountCheckbookFilter;
use App\Http\Requests\API\V1\BankAccountCheckbook\CreateRequest;
use App\Http\Requests\API\V1\BankAccountCheckbook\DeleteRequest;
use App\Http\Requests\API\V1\BankAccountCheckbook\UpdateRequest;
use App\Http\Resources\API\V1\BankAccountCheckbook\BankAccountCheckbookResource;
use App\Models\BankAccountCheckbook;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class BankAccountCheckbookController extends Controller
{
    /**
     * List checkbooks for a bank account.
     *
     * @param BankAccountCheckbookFilter $filter
     * @return AnonymousResourceCollection
     */
    public function index(BankAccountCheckbookFilter $filter): AnonymousResourceCollection
    {
        $request = $filter->getRequest();
        if (! empty($request['query'])) {
            return BankAccountCheckbookResource::collection(
                BankAccountCheckbook::search($request['query'])->query(function (Builder $builder) use ($request, $filter) {
                    return BankAccountCheckbookFilter::make($request)
                        ->apply($builder)
                        ->with(['bankAccount']);
                })->paginate($filter->paginate())
            );
        }
        return BankAccountCheckbookResource::collection(
            BankAccountCheckbook::filter($filter)->with(['bankAccount'])->paginate($filter->paginate())
        );
    }

    /**
     * Create a checkbook.
     *
     * @param CreateRequest $request
     * @return BankAccountCheckbookResource
     */
    public function store(CreateRequest $request): BankAccountCheckbookResource
    {
        $checkbook = BankAccountCheckbook::create($request->validated());
        return new BankAccountCheckbookResource($checkbook);
    }

    /**
     * Update a checkbook.
     *
     * @param UpdateRequest $request
     * @param string $id
     * @return BankAccountCheckbookResource
     */
    public function update(UpdateRequest $request, string $id): BankAccountCheckbookResource
    {
        $checkbook = BankAccountCheckbook::findOrFail($id);
        $checkbook->update($request->validated());
        return new BankAccountCheckbookResource($checkbook);
    }

    /**
     * Delete a checkbook.
     *
     * @param DeleteRequest $request
     * @param string $id
     * @return Response
     */
    public function delete(DeleteRequest $request, string $id): Response
    {
        BankAccountCheckbook::findOrFail($id)->delete();
        return response()->noContent();
    }
}
