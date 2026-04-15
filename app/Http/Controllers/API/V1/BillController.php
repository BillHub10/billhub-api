<?php

namespace App\Http\Controllers\API\V1;

use App\Exports\Bill\Account\AccountsExport;
use App\Exports\Bill\Return\ReturnsExport;
use App\Exports\BillsExport;
use App\Exports\ConceptsExport;
use App\Http\Controllers\Controller;
use App\Http\Filters\API\V1\Bill\BillFilter;
use App\Http\Requests\API\V1\Bill\CreateRequest;
use App\Http\Requests\API\V1\Bill\DeleteRequest;
use App\Http\Requests\API\V1\Bill\GetRequest;
use App\Http\Requests\API\V1\Bill\NotesRequest;
use App\Http\Requests\API\V1\Bill\PaymentRequest;
use App\Http\Requests\API\V1\Bill\UpdateRequest;
use App\Http\Resources\API\V1\Bill\BillResource;
use App\Http\Resources\API\V1\BillHistory\BillHistoryResource;
use App\Http\Resources\API\V1\Payment\PaymentResource;
use App\Models\Bill;
use App\Models\BillHistory;
use App\Models\Status;
use App\Services\BillWorkflowService;
use App\Services\CommissionService;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BillController extends Controller
{
    /**
     * Workflow service.
     *
     * @var BillWorkflowService
     */
    protected BillWorkflowService $workflowService;

    /**
     * Constructor.
     *
     * @param BillWorkflowService $workflowService
     */
    public function __construct(BillWorkflowService $workflowService)
    {
        $this->workflowService = $workflowService;
    }

    /**
     * Get all bills.
     *
     * @param BillFilter $filter
     * @return AnonymousResourceCollection
     */
    public function index(BillFilter $filter): AnonymousResourceCollection
    {
        $request = $filter->getRequest();
        if (! empty($request['query'])) {
            return BillResource::collection(
                Bill::search($request['query'])->query(function (Builder $builder) use ($request) {
                    return $builder
                        ->when($request->user()->hasRole(['billing.staff']), function (Builder $query) use ($request) {
                            return $query->whereIn('company_id', function ($pivot) use ($request) {
                                $pivot->select('company_id')
                                    ->from('user_company')
                                    ->where('user_id', $request->user()->id);
                            });
                        })
                        ->when($request->user()->hasRole(['leader', 'operation.staff']), function (Builder $query) use ($request) {
                            return $query->whereIn('help_desk_id', function ($pivot) use ($request) {
                                $pivot->select('help_desk_id')
                                    ->from('help_desk_user')
                                    ->where('user_id', $request->user()->id);
                            });
                        })
                        ->when($request->user()->hasRole('promoter'), function (Builder $query) use ($request) {
                            return $query->where('causer_id', $request->user()->id);
                        })
                        ->when($request->user()->hasRole('verification.staff'), function (Builder $query) use ($request) {
                            return $query->whereIn('company_id', function ($pivot) use ($request) {
                                $pivot->select('company_id')
                                    ->from('user_company')
                                    ->where('user_id', $request->user()->id);
                            });
                        })
                        ->with([
                            'client',
                            'account',
                            'industry',
                            'latestAreaStatuses.area',
                            'latestAreaStatuses.status',
                            'latestAreaStatuses.assignedUser.client',
                            'company',
                            'concepts',
                            'causer.client.fees',
                            'regime',
                            'seller',
                            'commissionSeller',
                        ])->withCount([
                            'returns'
                        ]);
                })->paginate($filter->paginate())
            );
        }

        return BillResource::collection(
            Bill::filter($filter)
                ->when($request->user()->hasRole(['billing.staff']), function (Builder $query) use ($request) {
                    return $query->whereIn('company_id', function ($pivot) use ($request) {
                        $pivot->select('company_id')
                            ->from('user_company')
                            ->where('user_id', $request->user()->id);
                    });
                })
                ->when($request->user()->hasRole(['leader', 'operation.staff']), function (Builder $query) use ($request) {
                    return $query->whereIn('help_desk_id', function ($pivot) use ($request) {
                        $pivot->select('help_desk_id')
                            ->from('help_desk_user')
                            ->where('user_id', $request->user()->id);
                    });
                })
                ->when($request->user()->hasRole('promoter'), function (Builder $query) use ($request) {
                    return $query->where('causer_id', $request->user()->id);
                })
                ->when($request->user()->hasRole('verification.staff'), function (Builder $query) use ($request) {
                    return $query->whereIn('company_id', function ($pivot) use ($request) {
                        $pivot->select('company_id')
                            ->from('user_company')
                            ->where('user_id', $request->user()->id);
                    });
                })
                ->with([
                    'client',
                    'client.fees',
                    'account',
                    'industry',
                    'latestAreaStatuses.area',
                    'latestAreaStatuses.status',
                    'latestAreaStatuses.assignedUser',
                    'company',
                    'concepts',
                    'causer.client.fees',
                    'regime',
                    'seller',
                    'commissionSeller',
                ])
                ->withCount([
                    'returns'
                ])->paginate($filter->paginate())
        );
    }

    /**
     * Get bill by ID.
     *
     * @param GetRequest $request
     * @param $id
     * @return BillResource
     */
    public function get(GetRequest $request, $id): BillResource
    {
        return new BillResource(Bill::with([
            'account',
            'latestAreaStatuses.area',
            'latestAreaStatuses.assignedUser',
            'latestAreaStatuses.status',
            'client',
            'company',
            'concepts',
            'causer.client.fees',
            'regime',
            'returns',
            'seller',
            'commissionSeller',
        ])->findOrFail($id));
    }

    /**
     * Creates a new bill.
     *
     * @param CreateRequest $request
     * @return BillResource
     */
    public function store(CreateRequest $request): BillResource
    {
        return DB::transaction(function () use ($request) {
            $validated = $request->validated();
            $concepts = collect($validated['concepts']);
            $payments = collect($validated['payments'] ?? null);

            // Calcular total de la factura
            $total = $concepts->sum('total');

            // Calcular comisiones con montos específicos
            $commissions = CommissionService::calculateCommissions(
                $validated['seller_id'],
                $validated['commission_type'],
                (float) $validated['commission_value'],
                $validated['commission_base'],
                $total,
            );

            // Calcular el total de comisiones
            $commissionTotal = CommissionService::calculateTotalCommission($commissions);

            // Crear la factura con TODOS los datos incluyendo comisiones
            $bill = Bill::create([
                ...$validated,
                'total' => $total,
                'commissions' => $commissions,
                'commission_total' => $commissionTotal,
            ]);

            $bill->concepts()->attach($concepts->mapWithKeys(function ($concept) {
                return [$concept['concept_id'] => $concept];
            }));

            if ($request['type'] === 'full') {
                foreach ($validated['returns'] as $return) {
                    if ($return['type'] !== 'bulk_payment') {
                        $bill->returns()->create([
                            ...$return,
                            'is_dispersion' => false,
                        ]);
                        continue;
                    }

                    if (!empty($return['massive'])) {
                        foreach ($return['massive'] as $massiveReturn) {
                            $bill->returns()->create([
                                ...$massiveReturn,
                                'is_dispersion' => true,
                            ]);
                        }
                    }
                }

            }


            foreach ($payments as $index => $payment) {
                upload_payment_file(
                    $bill,
                    $request->file("payments.$index.file"),
                    $payment['type'],
                    $payment['tracking_id'],
                    $payment['amount'],
                );
            }

            if (!empty($validated['related_bill_id'])) {
                Bill::whereKey($validated['related_bill_id'])
                    ->increment('relevance');
            }

            // Initialize the bill workflow here:
            $this->workflowService->start($bill);

            return new BillResource($bill->fresh());
        });
    }

    /**
     * Updates an existing bill.
     */
    public function update(UpdateRequest $request, $id): BillResource
    {
        $bill = Bill::findOrFail($id);
        $bill->update($request->validated());
        return new BillResource($bill);
    }

    /**
     * Updates a single field
     *
     * @param Request $request
     * @param $id
     * @param $field
     * @return BillResource
     */
    public function updateField(Request $request, $id, $field): BillResource
    {
        if ($field === 'status') {
            return new BillResource(Bill::updateOrCreate([
                'id' => $id,
            ], [
                'status_id' => Status::firstWhere('code', $request[$field])->id,
            ]));
        }

        return new BillResource(Bill::updateOrCreate([
            'id' => $request['id'],
        ], [
            $field => $request[$field],
        ]));
    }

    /**
     * Deletes a bill.
     */
    public function delete(DeleteRequest $request, $id): Response
    {
        $bill = Bill::findOrFail($id);
        $bill->delete();
        return response()->noContent();
    }

    /**
     * Add notes.
     *
     * @param NotesRequest $request
     * @param $id
     * @return JsonResponse
     */
    public function addNotes(NotesRequest $request, $id): JsonResponse
    {
        $bill = Bill::find($id);
        $user = $request->user();
        $history = $bill->history()->where('user_id', $user->id)->latest()->first();

        $history->notes = $request['notes'];

        $history->updateQuietly();

        return $this->ok();
    }

    /**
     * Take bill.
     *
     * @param Request $request
     * @param $id
     * @return JsonResponse
     */
    public function take(Request $request, $id): JsonResponse
    {
        Bill::find($id)->update([
            'assigned_user_id' => $request->user()->id,
        ]);
        return $this->ok();
    }

    /**
     * Next.
     *
     * @param Request $request
     * @param $id
     * @return JsonResponse
     * @throws Exception
     */
    public function next(Request $request, $id): JsonResponse
    {
        $bill = Bill::find($id);

        $userId = $request->user()?->id ?? null;

        $this->workflowService->advance($bill, $userId);

        return $this->ok();
    }

    /**
     * Cancel.
     *
     * @param Request $request
     * @param $id
     * @return JsonResponse
     */
    public function cancel(Request $request, $id): JsonResponse
    {
        Bill::find($id)->update([
            'status_id' => cancel_id(),
            'cancellation_reason' => $request['cancellation_reason']
        ]);
        return $this->ok();
    }

    /**
     * History.
     *
     * @param Request $request
     * @param $id
     * @return AnonymousResourceCollection
     */
    public function history(Request $request, $id): AnonymousResourceCollection
    {
        return BillHistoryResource::collection(
            BillHistory::with(['area', 'bill', 'status', 'user'])->where('bill_id', $id)->get()
        );
    }

    /**
     * Add a document.
     *
     * @param PaymentRequest $request
     * @param string $id
     * @return PaymentResource
     */
    public function addPayment(PaymentRequest $request, string $id): PaymentResource
    {
        $payment = upload_payment_file(
            Bill::find($id),
            $request->file('file'),
            $request->get('type'),
            $request->get('tracking_id'),
            $request->get('amount'),
        );

        return new PaymentResource($payment);
    }

    /**
     * Export.
     *
     * @param Request $request
     * @param $id
     * @return BinaryFileResponse
     */
    public function export(Request $request, $id): BinaryFileResponse
    {
        $bill = Bill::find($id);
        return Excel::download(new ConceptsExport($id), __('bill.files.export.single', ['internal_id' => $bill->internal_id]));
    }

    /**
     * Export all.
     *
     * @param BillFilter $filter
     * @return BinaryFileResponse
     * @throws Exception
     */
    public function exportAll(BillFilter $filter): BinaryFileResponse
    {
        $request = $filter->getRequest();

        $ids = [];

        if ($request->has('internal_ids') && is_string($request->get('internal_ids'))) {
            $ids = explode(',', $request->get('internal_ids'));
        }

        if ($request->has('internal_ids') && is_array($request->get('internal_ids'))) {
            $ids = $request->get('internal_ids');
        }

        if (! empty($ids)) {
            foreach(Bill::whereIn('internal_id', $ids)->cursor() as $bill) {
                $this->workflowService->advance($bill, $request->user()?->id);
            }
        }

        return Excel::download(new BillsExport($filter), __('bill.files.export.all', [
            'date' => Carbon::now()->format('Y-m-d-H-i-s'),
        ]));
    }

    /**
     * Export accounts.
     *
     * @param BillFilter $filter
     * @param string $bank
     * @return BinaryFileResponse
     */
    public function exportAccounts(BillFilter $filter, string $bank): BinaryFileResponse
    {
        return Excel::download(AccountsExport::make($filter, $bank)->export(), __('bill.files.export.accounts', [
            'date' => Carbon::now()->format('Y-m-d-H-i-s'),
            'bank' => $bank,
        ]));
    }

    /**
     * Export returns.
     *
     * @param BillFilter $filter
     * @return BinaryFileResponse
     * @throws Exception
     */
    public function exportReturns(BillFilter $filter): BinaryFileResponse
    {
        $request = $filter->getRequest();

        $ids = [];

        if ($request->has('internal_ids') && is_string($request->get('internal_ids'))) {
            $ids = explode(',', $request->get('internal_ids'));
        }

        if ($request->has('internal_ids') && is_array($request->get('internal_ids'))) {
            $ids = $request->get('internal_ids');
        }

        if (! empty($ids)) {
            foreach(Bill::whereIn('internal_id', $ids)->cursor() as $bill) {
                $this->workflowService->advance($bill, $request->user()?->id);
            }
        }

        return Excel::download(ReturnsExport::make($filter)->export(), __('bill.files.export.returns', [
            'date' => Carbon::now()->format('Y-m-d-H-i-s'),
            'bank' => $request->get('bank') ? $request->get('bank') . '_' : '',
        ]));
    }
}
