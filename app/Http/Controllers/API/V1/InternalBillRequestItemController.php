<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Filters\API\V1\InternalBillRequestItem\InternalBillRequestItemFilter;
use App\Http\Requests\API\V1\InternalBillRequestItem\AddPaymentsRequest;
use App\Http\Requests\API\V1\InternalBillRequestItem\GetRequest;
use App\Http\Requests\API\V1\InternalBillRequestItem\UpdateRequest;
use App\Http\Resources\API\V1\InternalBillRequestItem\InternalBillRequestItemResource;
use App\Models\InternalBillRequestItem;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Str;

class InternalBillRequestItemController extends Controller
{
    /**
     * Get all items.
     *
     * @param InternalBillRequestItemFilter $filter
     * @return AnonymousResourceCollection
     */
    public function index(InternalBillRequestItemFilter $filter): AnonymousResourceCollection
    {
        $request = $filter->getRequest();
        if (! empty($request['query'])) {
            return InternalBillRequestItemResource::collection(
                InternalBillRequestItem::search($request['query'])->paginate($filter->paginate())
            );
        }

        return InternalBillRequestItemResource::collection(
            InternalBillRequestItem::filter($filter)->with(['assignedUser', 'company', 'request.provider'])->paginate($filter->paginate())
        );
    }

    /**
     * Get items by ID.
     *
     * @param GetRequest $request
     * @return InternalBillRequestItemResource
     */
    public function get(GetRequest $request): InternalBillRequestItemResource
    {
        return new InternalBillRequestItemResource(
            InternalBillRequestItem::with(['assignedUser', 'company', 'request.provider'])->find($request['id'])
        );
    }

    /**
     * Updates an specific ID.
     *
     * @param UpdateRequest $request
     * @return InternalBillRequestItemResource
     */
    public function update(UpdateRequest $request): InternalBillRequestItemResource
    {
        $item = InternalBillRequestItem::updateOrCreate([
            'id' => $request['id'],
        ], $request->validated());
        return new InternalBillRequestItemResource($item);
    }

    /**
     * Attach payments to an InternalBillRequestItem.
     *
     * @param AddPaymentsRequest $request
     * @param string $id
     * @return InternalBillRequestItemResource
     */
    public function addPayments(AddPaymentsRequest $request, string $id): InternalBillRequestItemResource
    {
        $item = InternalBillRequestItem::with(['request', 'company'])->find($id);

        $validated = $request->validated();

        foreach ($validated['payments'] as $p) {

            $uploaded = $p['file'];
            $ext = $uploaded->getClientOriginalExtension();
            $random = Str::random(8);
            $fileNameStored = "{$item->id}_{$random}.{$ext}";

            $disk = config('filesystems.default', 'public');
            $filePath = $uploaded->storeAs("payments/{$item->id}", $fileNameStored, $disk);

            $item->payments()->create([
                'bank_id'     => $p['bank_id'],
                'amount'      => $p['amount'],
                'file_path'   => $filePath,
                'file_name'   => $uploaded->getClientOriginalName(),
                'file_type'   => $uploaded->getClientMimeType(),
                'file_size'   => $uploaded->getSize(),
                'hash_driver' => config('hashing.files.driver', 'sha256'),
                'hash'        => hash_file(config('hashing.files.driver', 'sha256'), $uploaded->getRealPath()),
            ]);
        }

        $item->markStatus('verified', $request->user()->id);

        $item->createInternalBill();

        $item->request->refreshStatus();

        return new InternalBillRequestItemResource(
            $item->fresh(['payments', 'request'])
        );
    }
}
