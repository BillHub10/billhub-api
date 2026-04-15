<?php

namespace App\Http\Controllers\API\V1;

use App\Enums\InternalBillRequestCancellationReason;
use App\Http\Controllers\Controller;
use App\Http\Filters\API\V1\InternalBillRequest\InternalBillRequestFilter;
use App\Http\Requests\API\V1\InternalBillRequest\AddPaymentsRequest;
use App\Http\Requests\API\V1\InternalBillRequest\CancelRequest;
use App\Http\Requests\API\V1\InternalBillRequest\CreateRequest;
use App\Http\Requests\API\V1\InternalBillRequest\DeleteRequest;
use App\Http\Requests\API\V1\InternalBillRequest\GetRequest;
use App\Http\Requests\API\V1\InternalBillRequest\UpdateRequest;
use App\Http\Resources\API\V1\ActivityLog\ActivityLogResource;
use App\Http\Resources\API\V1\InternalBill\InternalBillResource;
use App\Http\Resources\API\V1\InternalBillRequest\InternalBillRequestResource;
use App\Http\Resources\API\V1\InternalBillRequestPayment\InternalBillRequestPaymentResource;
use App\Models\Area;
use App\Models\Company;
use App\Models\IndustryCreditCycle;
use App\Models\IndustryCreditTransaction;
use App\Models\InternalBill;
use App\Models\InternalBillRequest;
use App\Models\Payment;
use App\Models\User;
use App\Services\InternalBillRequestWorkflowService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;

class InternalBillRequestController extends Controller
{
    /**
     * Workflow service.
     *
     * @var InternalBillRequestWorkflowService
     */
    protected InternalBillRequestWorkflowService $workflowService;

    /**
     * Constructor.
     *
     * @param InternalBillRequestWorkflowService $workflowService
     */
    public function __construct(InternalBillRequestWorkflowService $workflowService)
    {
        $this->workflowService = $workflowService;
    }

    /**
     * Get all requests.
     *
     * @param InternalBillRequestFilter $filter
     * @return AnonymousResourceCollection
     */
    public function index(InternalBillRequestFilter $filter): AnonymousResourceCollection
    {
        $request = $filter->getRequest();
        $user = $request->user();

        $with = [
            'bankAccount.bank',
            'provider',
            'receiver',
            'canceledBy',
            'latestAreaStatuses.area',
            'latestAreaStatuses.status',
            'latestAreaStatuses.assignedUser.client',
            'latestAreaStatuses.completedBy',
        ];

        if (! empty($request['query'])) {
            return InternalBillRequestResource::collection(
                InternalBillRequest::search($request['query'])
                    ->query(fn ($builder) =>
                    $builder
                        ->with($with)
                        ->visibleForUser($user)
                    )
                    ->paginate($filter->paginate())
            );
        }

        return InternalBillRequestResource::collection(
            InternalBillRequest::filter($filter)
                ->with($with)
                ->visibleForUser($user)
                ->paginate($filter->paginate())
        );
    }

    /**
     * Get request by ID.
     *
     * @param GetRequest $request
     * @param string $id
     * @return InternalBillRequestResource
     */
    public function get(GetRequest $request, string $id): InternalBillRequestResource
    {
        return new InternalBillRequestResource(InternalBillRequest::with([
            'bankAccount.bank',
            'provider',
            'receiver',
            'latestAreaStatuses.area',
            'latestAreaStatuses.status',
            'latestAreaStatuses.assignedUser.client',
            'bills.payments.bank',
            'bills.issuer',
        ])->find($id));
    }

    /**
     * Creates a request.
     *
     * @param CreateRequest $request
     * @return InternalBillRequestResource
     */
    public function store(CreateRequest $request): InternalBillRequestResource
    {
        return DB::transaction(function () use ($request) {
            $data = $request->validated();
            $userId = $request->user()?->id;

            $ibr = InternalBillRequest::create([
                'type'               => $data['type'],
                'receiver_company_id'=> $data['receiver_company_id'] ?? null,
                'bank_account_id'    => $data['bank_account_id'] ?? null,
                'provider_id'        => $data['provider_id'] ?? null,
                'provider_clabe'     => $data['provider_clabe'] ?? null,
                'hours'              => $data['hours'] ?? null,
                'requested_amount'   => $data['requested_amount'],
                'created_by'         => $userId,
            ]);

            if ($data['type'] === 'single') {
                $startArea = $this->workflowService->start($ibr, $userId);

                if ($startArea !== 'verification') {
                    $this->workflowService->autoAdvance($ibr);
                }

                return new InternalBillRequestResource(
                    $ibr->load(['items'])
                );
            }

            if ($data['type'] === 'package') {

                foreach ($data['items'] as $item) {

                    $assignedUser = Company::find($item['company_id'])
                        ->users()
                        ->whereHas('roles', function ($q) {
                            $q->where('name', 'verification.staff');
                        })
                        ->first();

                    $ibr->items()->create([
                        'company_id'       => $item['company_id'],
                        'amount'           => $item['amount'],
                        'status'           => 'pending',
                        'assigned_user_id' => $assignedUser?->id,
                    ]);
                }

                $ibr->refreshStatus();
            }

            return new InternalBillRequestResource(
                $ibr->load(['items'])
            );
        });
    }

    /**
     * Updates a request.
     *
     * @param UpdateRequest $request
     * @return InternalBillRequestResource
     */
    public function update(UpdateRequest $request): InternalBillRequestResource
    {
        $ibr = InternalBillRequest::updateOrCreate([
            'id' => $request['id'],
        ], $request->validated());
        return new InternalBillRequestResource($ibr);
    }

    /**
     * Deletes a request.
     *
     * @param DeleteRequest $request
     * @return Response
     */
    public function delete(DeleteRequest $request): Response
    {
        InternalBillRequest::find($request['id'])->delete();
        return response()->noContent();
    }

    /**
     * Cancel.
     *
     * @param CancelRequest $request
     * @param string $id
     * @return JsonResponse
     */
    public function cancel(CancelRequest $request, string $id): JsonResponse
    {
        $ibr = InternalBillRequest::findOrFail($id);

        if ($ibr->status !== 'canceled') {
            $ibr->cancel(
                $request->input('cancellation_reason'),
                auth()->id()
            );
        }

        return $this->ok();
    }

    /**
     * Attach payments to an InternalBillRequest and generate InternalBills.
     *
     * @param Request $request
     * @param string $id
     * @return AnonymousResourceCollection
     * @throws Exception
     */
    public function attachPayments(Request $request, string $id): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'data' => 'required|array|min:1',
            'data.*.issuer_company_id' => 'required|uuid|exists:companies,id',
            'data.*.payments' => 'required|array|min:1',
            'data.*.payments.*.id' => 'nullable|uuid|exists:payments,id',
            'data.*.payments.*.file' => 'required_without:data.*.payments.*.id|file',
            'data.*.payments.*.amount' => 'required|numeric|min:0',
            'data.*.payments.*.bank_id' => 'required|string|size:3|exists:banks,id',
            'data.*.payments.*.reference' => 'nullable|string|max:40',
            'data.*.payments.*.tracking_key' => 'nullable|string|max:30',
            'data.*.payments.*.status' => 'nullable|string|max:40',
        ]);

        $ibr  = InternalBillRequest::with('receiver.industry')->findOrFail($id);
        $user = $request->user();

        $hadPaymentsBefore = Payment::whereHasMorph(
            'payable',
            [InternalBill::class],
            fn ($q) => $q->where('internal_bill_request_id', $ibr->id)
        )->exists();

        $bills      = collect();
        $difference = 0.0;

        DB::transaction(function () use ($validated, $ibr, $request, &$bills, &$difference) {

            foreach ($validated['data'] as $itemIndex => $item) {

                $issuerCompanyId = $item['issuer_company_id'];
                $paymentsData   = collect($item['payments']);

                $existing = $paymentsData->whereNotNull('id');
                $new      = $paymentsData->whereNull('id');

                $internalBill = InternalBill::firstOrCreate(
                    [
                        'internal_bill_request_id' => $ibr->id,
                        'issuer_company_id'        => $issuerCompanyId,
                    ],
                    [
                        'receiver_company_id' => $ibr->receiver_company_id,
                        'amount'              => 0,
                        'status'              => 'pending',
                        'billing_status'      => 'pending',
                        'type'                => $ibr->type,
                    ]
                );

                foreach ($existing as $p) {
                    Payment::whereKey($p['id'])->update([
                        'bank_id'      => $p['bank_id'],
                        'reference'    => $p['reference'] ?? null,
                        'tracking_key' => $p['tracking_key'] ?? null,
                        'amount'       => $p['amount'],
                        'status'       => $p['status'] ?? 'pending',
                    ]);
                }

                foreach ($new as $paymentIndex => $p) {

                    $uploadedFile = $request->file(
                        "data.{$itemIndex}.payments.{$paymentIndex}.file"
                    );

                    $filePath = $fileName = $fileType = $fileSize = $fileHash = null;

                    if ($uploadedFile instanceof UploadedFile) {
                        $ext  = $uploadedFile->getClientOriginalExtension();
                        $name = "{$internalBill->id}_" . Str::random(8) . ".{$ext}";

                        $filePath = $uploadedFile->storeAs(
                            "payments/{$internalBill->id}",
                            $name
                        );

                        $fileHash = hash_file(
                            config('hashing.files.driver', 'sha256'),
                            $uploadedFile->getRealPath()
                        );

                        $fileName = $uploadedFile->getClientOriginalName();
                        $fileType = $uploadedFile->getClientMimeType();
                        $fileSize = $uploadedFile->getSize();
                    }

                    $internalBill->payments()->create([
                        'bank_id'      => $p['bank_id'],
                        'reference'    => $p['reference'] ?? null,
                        'tracking_key' => $p['tracking_key'] ?? null,
                        'amount'       => $p['amount'],
                        'status'       => $p['status'] ?? 'pending',
                        'file_path'    => $filePath,
                        'file_name'    => $fileName,
                        'file_type'    => $fileType,
                        'file_size'    => $fileSize,
                        'hash_driver'  => config('hashing.files.driver', 'sha256'),
                        'hash'         => $fileHash,
                    ]);
                }

                $internalBill->update([
                    'amount' => $internalBill->payments()->sum('amount'),
                ]);

                $bills->push(
                    $internalBill->load(['issuer', 'receiver', 'payments'])
                );
            }

            $approvedSum = Payment::whereHasMorph(
                'payable',
                [InternalBill::class],
                fn ($q) => $q->where('internal_bill_request_id', $ibr->id)
            )
                ->where('status', 'approved')
                ->sum('amount');

            $requestAmount = (float) $ibr->amount;
            $difference    = round($approvedSum - $requestAmount, 2);

            if ($difference > 0) {
                $exists = InternalBill::where('internal_bill_request_id', $ibr->id)
                    ->where('type', 'single')
                    ->exists();

                if (! $exists) {
                    $bills->push(
                        InternalBill::create([
                            'internal_bill_request_id' => $ibr->id,
                            'issuer_company_id'        => $ibr->issuer_company_id,
                            'receiver_company_id'      => $ibr->receiver_company_id,
                            'amount'                   => $difference,
                            'status'                   => 'pending',
                            'billing_status'           => 'pending',
                            'type'                     => 'single',
                        ])->load(['issuer', 'receiver', 'payments'])
                    );
                }
            }

            if ($difference < 0 && $ibr->receiver?->industry) {
                $missing  = abs($difference);
                $industry = $ibr->receiver->industry;
                $cycle    = IndustryCreditCycle::currentFor($industry);

                IndustryCreditTransaction::updateOrCreate(
                    [
                        'billable_type' => InternalBillRequest::class,
                        'billable_id'   => $ibr->id,
                        'type'          => 'debit',
                    ],
                    [
                        'industry_id'              => $industry->id,
                        'industry_credit_cycle_id' => $cycle->id,
                        'amount'                   => $missing,
                        'description'              => 'Saldo pendiente por comprobante menor al solicitado',
                    ]
                );
            }
        });

        $hasPaymentsNow = Payment::whereHasMorph(
            'payable',
            [InternalBill::class],
            fn ($q) => $q->where('internal_bill_request_id', $ibr->id)
        )->exists();

        $currentVerification = $ibr->areaStatuses()
            ->where('is_active', true)
            ->whereHas('area', fn ($q) => $q->where('code', 'verification'))
            ->whereHas('status', fn ($q) => $q->where('code', 'in_progress'))
            ->exists();

        if (! $hadPaymentsBefore && $hasPaymentsNow && $currentVerification) {
            $this->workflowService->completeVerification(
                $ibr,
                $user?->id
            );
        }

        /**
         * 🔒 SOLO aquí puede pasar a finished
         */
        $ibr->refresh();

        if (
            $ibr->status === 'completed'
            && $difference === 0.0
        ) {
            $ibr->update(['status' => 'finished']);
        }

        return InternalBillResource::collection($bills);
    }

    /**
     * Sync payments.
     *
     * @param AddPaymentsRequest $request
     * @param string $id
     * @return AnonymousResourceCollection
     */
    public function syncPayments(AddPaymentsRequest $request, string $id): AnonymousResourceCollection
    {
        $billRequest = InternalBillRequest::findOrFail($id);

        $user = $request->user();

        $hadPaymentsBefore = $billRequest->payments()->exists();

        $paymentsData = $request->validated('payments');

        $billRequest->payments()->delete();

        $created = [];

        foreach ($paymentsData as $payment) {
            $created[] = $billRequest->payments()->create($payment);
        }

        $hasPaymentsNow = !empty($created);

        if (! $hadPaymentsBefore && $hasPaymentsNow) {
            $this->workflowService->completeVerification(
                $billRequest,
                $user?->id
            );
        }

        return InternalBillRequestPaymentResource::collection($created);
    }

    public function approveVerification(Request $request, string $id): JsonResponse
    {
        $ibr = InternalBillRequest::findOrFail($id);

        $this->workflowService->approveVerification(
            $ibr,
            $request->user()?->id
        );

        return $this->ok();
    }

    public function completeBilling(Request $request, string $id): JsonResponse
    {
        $ibr = InternalBillRequest::findOrFail($id);

        $this->workflowService->completeBilling(
            $ibr,
            $request->user()?->id
        );

        return $this->ok();
    }

    /**
     * Next.
     *
     * @param Request $request
     * @param string $id
     * @return JsonResponse
     * @throws Exception
     */
    public function next(Request $request, string $id): JsonResponse
    {
        $ibr = InternalBillRequest::findOrfail($id);
        $this->workflowService->advance($ibr, auth()->user()?->id);
        return $this->ok();
    }

    /**
     * Activity log.
     *
     * @param GetRequest $request
     * @param string $id
     * @return AnonymousResourceCollection
     */
    public function activityLog(GetRequest $request, string $id): AnonymousResourceCollection
    {
        return ActivityLogResource::collection(
            Activity::with(['causer'])->where('subject_id', $id)->get()
        );
    }
}
