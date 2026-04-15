<?php

namespace App\Http\Controllers\API\V1;

use App\Exports\FolioExport;
use App\Http\Controllers\Controller;
use App\Http\Filters\API\V1\Transaction\TransactionFilter;
use App\Http\Requests\API\V1\Transaction\CreateRequest;
use App\Http\Requests\API\V1\Transaction\DeleteRequest;
use App\Http\Requests\API\V1\Transaction\GetRequest;
use App\Http\Requests\API\V1\Transaction\UpdateRequest;
use App\Http\Resources\API\V1\Transaction\TransactionResource;
use App\Models\Transaction;
use App\Support\Transaction\TransactionFactory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TransactionController extends Controller
{
    /**
     * Get all transactions.
     */
    public function index(TransactionFilter $filter): AnonymousResourceCollection
    {
        $request = $filter->getRequest();

        return TransactionResource::collection(
            Transaction::with(['from.client', 'to.client', 'bank'])
                ->filter($filter)
                ->paginate($filter->paginate())
        );
    }

    /**
     * Get transaction by ID.
     */
    public function get(GetRequest $request): TransactionResource
    {
        return new TransactionResource(
            Transaction::with(['from.client', 'to.client', 'account', 'bank', 'cashProvider'])
                ->find($request['id'])
        );
    }

    /**
     * Creates a transaction.
     *
     * @param CreateRequest $request
     * @return TransactionResource|JsonResponse
     */
    public function store(CreateRequest $request): TransactionResource|JsonResponse
    {
        return DB::transaction(function () use ($request) {
            return new TransactionResource(
                TransactionFactory::make($request->input('type'), $request->all(), null, true)
            );
        });
    }

    /**
     * Updates a transaction.
     */
    public function update(UpdateRequest $request): TransactionResource
    {
        $transaction = Transaction::updateOrCreate([
            'id' => $request['id'],
        ], $request->validated());

        return new TransactionResource($transaction);
    }

    /**
     * Deletes a transaction.
     */
    public function delete(DeleteRequest $request): Response
    {
        Transaction::find($request['id'])->delete();

        return response()->noContent();
    }

    /**
     * Get related transactions.
     */
    public function tracking(GetRequest $request): AnonymousResourceCollection
    {
        return TransactionResource::collection(Transaction::with([
            'from.client', 'to.client', 'account', 'bank'
        ])->where(
            'tracking_id',
            Transaction::find($request['id'])->tracking_id
        )->get());
    }

    /**
     * Get folio export.
     *
     * @param GetRequest $request
     * @return BinaryFileResponse
     */
    public function folio(GetRequest $request): BinaryFileResponse
    {
        return Excel::download(new FolioExport($request), 'folio.xlsx');
    }
}
