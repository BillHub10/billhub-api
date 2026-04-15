<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Filters\API\V1\BankAccount\BankAccountFilter;
use App\Http\Filters\API\V1\BankAccountUpload\BankAccountUploadFilter;
use App\Http\Requests\API\V1\BankAccount\CreateHoldRequest;
use App\Http\Requests\API\V1\BankAccount\CreateRequest;
use App\Http\Requests\API\V1\BankAccount\DeleteRequest;
use App\Http\Requests\API\V1\BankAccount\GetRequest;
use App\Http\Requests\API\V1\BankAccount\StoreDocumentRequest;
use App\Http\Requests\API\V1\BankAccount\UpdateRequest;
use App\Http\Resources\API\V1\BankAccount\BankAccountResource;
use App\Http\Resources\API\V1\BankAccountCheckbook\BankAccountCheckbookResource;
use App\Http\Resources\API\V1\BankAccountHold\BankAccountHoldResource;
use App\Http\Resources\API\V1\BankAccountUpload\BankAccountUploadResource;
use App\Http\Resources\API\V1\Document\DocumentResource;
use App\Models\BankAccount;
use App\Models\BankAccountHold;
use App\Models\BankAccountUpload;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class BankAccountController extends Controller
{
    /**
     * Get all bank accounts.
     *
     * @param BankAccountFilter $filter
     * @return AnonymousResourceCollection
     */
    public function index(BankAccountFilter $filter): AnonymousResourceCollection
    {
        $request = $filter->getRequest();
        $user = Auth::user();

        $query = BankAccount::query()
            ->with(['bank', 'client.company', 'latestUpload', 'statuses']);

        if ($user->hasRole('operation.staff')) {
            $companyIds = $user->companies->pluck('id');

            $query->whereHas('client.company', function (Builder $q) use ($companyIds) {
                $q->whereIn('companies.id', $companyIds);
            });
        }

        if (!empty($request['query'])) {
            return BankAccountResource::collection(
                BankAccount::search($request['query'])
                    ->query(function (Builder $builder) use ($request, $filter, $query) {

                        $builder->whereHas('client.company', function ($q) {
                            $user = auth()->user();

                            if ($user->hasRole('operation.staff')) {
                                $q->whereIn('companies.id', $user->companies->pluck('id'));
                            }
                        });

                        return BankAccountFilter::make($request)
                            ->apply($builder)
                            ->with(['bank', 'client.company', 'latestUpload', 'statuses']);
                    })
                    ->paginate($filter->paginate())
            );
        }

        return BankAccountResource::collection(
            $query->filter($filter)->paginate($filter->paginate())
        );
    }

    /**
     * Get bank account by ID.
     *
     * @param GetRequest $request
     * @param $id
     * @return BankAccountResource
     */
    public function get(GetRequest $request, $id): BankAccountResource
    {
        return new BankAccountResource(
            BankAccount::with(['bank', 'checkbooks', 'client.company', 'latestUpload', 'statuses'])->where('id', $id)->orWhere('account_number', $id)->first()
        );
    }

    /**
     * Creates a bank account.
     *
     * @param CreateRequest $request
     * @return BankAccountResource
     */
    public function store(CreateRequest $request): BankAccountResource
    {
        return new BankAccountResource(
            BankAccount::create($request->validated())
        );
    }

    /**
     * Updates a bank account.
     *
     * @param UpdateRequest $request
     * @return BankAccountResource
     */
    public function update(UpdateRequest $request): BankAccountResource
    {
        $account = BankAccount::updateOrCreate([
            'id' => $request['id'],
        ], $request->validated());

        return new BankAccountResource($account);
    }

    /**
     * Deletes a bank account.
     *
     * @param DeleteRequest $request
     * @return Response
     */
    public function delete(DeleteRequest $request): Response
    {
        $account = BankAccount::find($request['id']);
        $account->delete();

        return response()->noContent();
    }

    /**
     * Get checkbooks.
     *
     * @param GetRequest $request
     * @param string $id
     * @return AnonymousResourceCollection
     */
    public function checkbooks(GetRequest $request, string $id): AnonymousResourceCollection
    {
        $account = BankAccount::findOrFail($id);

        return BankAccountCheckbookResource::collection(
            $account->checkbooks()->get()
        );
    }

    /**
     * Get upload history for a bank account.
     *
     * @param GetRequest $request
     * @param string $id
     * @return AnonymousResourceCollection
     */
    public function uploads(GetRequest $request, string $id): AnonymousResourceCollection
    {
        $account = BankAccount::findOrFail($id);

        $companyId = $account->client->company->id ?? null;
        $bankId    = $account->bank_id;

        $filter = BankAccountUploadFilter::make($request);

        $query = BankAccountUpload::query()
            ->where(function ($q) use ($id, $companyId, $bankId) {
                $q->where('bank_account_id', $id)
                    ->orWhere(function ($q) use ($companyId, $bankId) {
                        $q->whereNull('bank_account_id')
                            ->where('company_id', $companyId)
                            ->where('bank_id', $bankId);
                    });
            });

        $filter->apply($query);

        return BankAccountUploadResource::collection(
            $query->paginate($filter->paginate())
        );
    }

    /**
     * Create a hold for the bank account.
     *
     * @param CreateHoldRequest $request
     * @param string $id
     * @return BankAccountHoldResource
     */
    public function createHold(CreateHoldRequest $request, string $id): BankAccountHoldResource
    {
        $hold = BankAccount::find($id)->holds()->create(
            Arr::except($request->validated(), ['id'])
        );

        return new BankAccountHoldResource($hold);
    }

    /**
     * Deletes a hold.
     *
     * @param GetRequest $request
     * @param string $id
     * @param string $holdId
     * @return JsonResponse
     */
    public function deleteHold(GetRequest $request, string $id, string $holdId): JsonResponse
    {
        $account = BankAccount::find($id);

        BankAccountHold::find($holdId)->delete();

        return $this->ok();
    }

    /**
     * Holds.
     *
     * @param GetRequest $request
     * @param string $id
     * @return AnonymousResourceCollection
     */
    public function holds(GetRequest $request, string $id): AnonymousResourceCollection
    {
        $account = BankAccount::find($id);

        return BankAccountHoldResource::collection(
            $account->holds()->get()
        );
    }

    /**
     * Get bank account documents.
     *
     * GET /bank-accounts/{id}/documents
     */
    public function documents(GetRequest $request, string $id): AnonymousResourceCollection
    {
        $account = BankAccount::findOrFail($id);

        return DocumentResource::collection(
            $account->documents()
                ->latest()
                ->get()
        );
    }

    /**
     * Upload or replace a bank account document.
     *
     * POST /bank-accounts/{id}/documents
     */
    public function storeDocument(StoreDocumentRequest $request, string $id): DocumentResource
    {
        $account = BankAccount::findOrFail($id);

        $file = $request->file('file');
        $type = $request->input('type');

        $existing = $account->documents()->where('type', $type)->first();

        if ($existing) {
            Storage::delete($existing->file_path);
            $existing->delete();
        }

        $path = $file->store("bank_accounts/{$account->id}/documents");

        $document = $account->documents()->create([
            'type' => $type,
            'file_path' => $path,
            'file_name' => $file->getClientOriginalName(),
            'file_type' => $file->getMimeType(),
            'file_ext' => $file->getClientOriginalExtension(),
            'file_size' => $file->getSize(),
            'hash_driver' => config('hashing.files.driver', 'sha256'),
            'hash' => hash_file('sha256', $file->getRealPath()),
        ]);

        return new DocumentResource($document);
    }
}
