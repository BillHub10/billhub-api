<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Filters\API\V1\BankTransaction\BankTransactionFilter;
use App\Http\Requests\API\V1\BankTransaction\CreateRequest;
use App\Http\Requests\API\V1\BankTransaction\DeleteRequest;
use App\Http\Requests\API\V1\BankTransaction\GetRequest;
use App\Http\Resources\API\V1\BankTransaction\BankTransactionResource;
use App\Models\BankTransaction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class BankTransactionController extends Controller
{
    /**
     * Get all bank transactions.
     *
     * @param BankTransactionFilter $filter
     * @return AnonymousResourceCollection
     */
    public function index(BankTransactionFilter $filter): AnonymousResourceCollection
    {
        $request = $filter->getRequest();
        if (! empty($request['query'])) {
            return BankTransactionResource::collection(
                BankTransaction::search($request['query'])->query(function (Builder $builder) use ($request, $filter) {
                    return BankTransactionFilter::make($request)
                        ->apply($builder)
                        ->with(['bank']);
                })->paginate($filter->paginate())
            );
        }
        return BankTransactionResource::collection(
            BankTransaction::filter($filter)->with(['bank'])->paginate($filter->paginate())
        );
    }

    /**
     * Get bank transaction by ID.
     *
     * @param GetRequest $request
     * @param $id
     * @return BankTransactionResource
     */
    public function get(GetRequest $request, $id): BankTransactionResource
    {
        return new BankTransactionResource(
            BankTransaction::with(['bank'])->where('id', $id)->first()
        );
    }

    /**
     * Creates bank transactions.
     *
     * @param CreateRequest $request
     * @return JsonResponse
     */
    public function store(CreateRequest $request): JsonResponse
    {
        $transactions = $request->input('transactions');

        DB::transaction(function () use ($transactions) {
            foreach ($transactions as $transactionData) {
                $checksum = BankTransaction::generateChecksum($transactionData);

                BankTransaction::updateOrCreate(
                    ['checksum' => $checksum],
                    $transactionData
                );
            }
        });

        return $this->ok();
    }


    /**
     * Deletes a bank transaction.
     *
     * @param DeleteRequest $request
     * @return Response
     */
    public function delete(DeleteRequest $request): Response
    {
        $transaction = BankTransaction::find($request['id']);
        $transaction->delete();

        return response()->noContent();
    }
}
