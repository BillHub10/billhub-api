<?php

namespace App\Http\Controllers\API\V1;

use App\Exports\InternalBillsExport;
use App\Http\Controllers\Controller;
use App\Http\Filters\API\V1\InternalBill\InternalBillFilter;
use App\Http\Requests\API\V1\InternalBill\CancelRequest;
use App\Http\Requests\API\V1\InternalBill\CreateRequest;
use App\Http\Requests\API\V1\InternalBill\DeleteRequest;
use App\Http\Requests\API\V1\InternalBill\GetRequest;
use App\Http\Requests\API\V1\InternalBill\UpdateRequest;
use App\Http\Resources\API\V1\InternalBill\InternalBillResource;
use App\Models\InternalBill;
use App\Services\InternalBillWorkflowService;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class InternalBillController extends Controller
{
    /**
     * Get all internal bills.
     *
     * @param InternalBillFilter $filter
     * @return AnonymousResourceCollection
     */
    public function index(InternalBillFilter $filter): AnonymousResourceCollection
    {
        $request = $filter->getRequest();

        if (! empty($request['query'])) {
            return InternalBillResource::collection(
                InternalBill::search($request['query'], function (Builder $builder) {
                    return $builder
                        ->when(request()->user()?->hasRole('billing.internal'), function (Builder $builder) {
                            $builder->where('assigned_user_id', request()->user()?->id);
                        })
                        ->with(['assignedUser', 'issuer', 'receiver']);
                })->paginate($filter->paginate())
            );
        }

        return InternalBillResource::collection(
            InternalBill::filter($filter)
                ->when(request()->user()?->hasRole('billing.internal'), function (Builder $builder) {
                    $builder->where('assigned_user_id', request()->user()?->id);
                })
                ->with([
                    'issuer',
                    'receiver',
                ])
                ->paginate($filter->paginate())
        );
    }

    /**
     * Get internal bill by ID.
     *
     * @param GetRequest $request
     * @return InternalBillResource
     */
    public function get(GetRequest $request): InternalBillResource
    {
        return new InternalBillResource(InternalBill::with([
            'assignedUser',
            'issuer',
            'receiver',
        ])->find($request['id']));
    }

    /**
     * Deletes an internal bill.
     *
     * @param DeleteRequest $request
     * @return Response
     */
    public function delete(DeleteRequest $request): Response
    {
        InternalBill::find($request['id'])->delete();
        return response()->noContent();
    }

    /**
     * Cancel.
     *
     * @param CancelRequest $request
     * @param $id
     * @return JsonResponse
     */
    public function cancel(CancelRequest $request, $id): JsonResponse
    {
        InternalBill::find($id)->update([
            'status' => 'cancelled',
            'cancellation_reason' => $request->input('cancellation_reason'),
        ]);
        return $this->ok();
    }

    /**
     * Export all.
     *
     * @param InternalBillFilter $filter
     * @return BinaryFileResponse
     * @throws Exception
     */
    public function exportAll(InternalBillFilter $filter): BinaryFileResponse
    {
        $request = $filter->getRequest();

        return Excel::download(new InternalBillsExport($filter), __('bill.files.export.all', [
            'date' => Carbon::now()->format('Y-m-d-H-i-s'),
        ]));
    }
}
