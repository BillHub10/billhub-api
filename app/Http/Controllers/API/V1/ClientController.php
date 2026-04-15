<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Filters\API\V1\BankAccount\BankAccountFilter;
use App\Http\Filters\API\V1\Client\ClientFilter;
use App\Http\Requests\API\V1\Client\CreateRequest;
use App\Http\Requests\API\V1\Client\DeleteRequest;
use App\Http\Requests\API\V1\Client\GetRequest;
use App\Http\Requests\API\V1\Client\UpdateRequest;
use App\Http\Resources\API\V1\Account\AccountResource;
use App\Http\Resources\API\V1\BankAccount\BankAccountResource;
use App\Http\Resources\API\V1\Client\ClientResource;
use App\Http\Resources\API\V1\Concept\ConceptResource;
use App\Http\Resources\API\V1\Fee\FeeResource;
use App\Http\Resources\API\V1\Template\TemplateResource;
use App\Http\Resources\API\V1\User\UserResource;
use App\Models\Client;
use App\Models\Fee;
use App\Models\Template;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class ClientController extends Controller
{
    /**
     * Get all clients.
     *
     * @param ClientFilter $filter
     * @return AnonymousResourceCollection
     */
    public function index(ClientFilter $filter): AnonymousResourceCollection
    {
        $request = $filter->getRequest();
        if (! empty($request['query'])) {
            return ClientResource::collection(
                Client::search($request['query'])->query(function (Builder $builder) use ($request) {
                    return ClientFilter::make($request)
                        ->apply($builder)
                        ->when(
                            $request->user()->hasRole('leader') && $request->query('role') === 'promoter',
                            function ($query) use ($request) {
                                $query->whereIn('user_id', $request->user()->helpDesks()->first()?->users?->pluck('id'));
                    })->with([
                        'country',
                        'company',
                        'fees',
                        'industry',
                        'state',
                        'city',
                        'user.helpDesks',
                        'user',
                    ]);
                })->paginate($filter->paginate())
            );
        }

        return ClientResource::collection(
            Client::filter($filter)
                ->when($request->user()->hasRole('leader') && $request->query('role') === 'promoter', function (Builder $builder) use ($request) {
                    $builder->whereIn('user_id', $request->user()->helpDesk()->first()?->users?->pluck('id'));
                })
                ->with([
                    'country',
                    'company',
                    'fees',
                    'industry',
                    'state',
                    'city',
                    'user.helpDesks',
                ])
                ->paginate($filter->paginate())
        );
    }

    /**
     * Get client by ID.
     *
     * @param GetRequest $request
     * @return ClientResource
     */
    public function get(GetRequest $request): ClientResource
    {
        return new ClientResource(
            Client::with([
                'accounts',
                'company',
                'country',
                'industry',
                'state',
                'city',
                'user.helpDesks'
            ])
                ->find($request['id'])
        );
    }

    /**
     * Creates a client.
     *
     * @param CreateRequest $request
     * @return ClientResource
     */
    public function store(CreateRequest $request): ClientResource
    {
        return DB::transaction(function () use ($request) {
            return new ClientResource(
                Client::create($request->validated())
            );
        });
    }

    /**
     * Updates a client.
     *
     * @param UpdateRequest $request
     * @return ClientResource
     */
    public function update(UpdateRequest $request): ClientResource
    {
        return new ClientResource(
            Client::updateOrCreate([
                'id' => $request['id'],
            ], $request->validated())
        );
    }

    /**
     * Deletes a client.
     *
     * @param DeleteRequest $request
     * @return Response
     */
    public function delete(DeleteRequest $request): Response
    {
        $client = Client::find($request['id']);
        ($client?->user ?? $client)->delete();
        return response()->noContent();
    }

    /**
     * Client bank accounts.
     *
     * @param GetRequest $request
     * @param string $id
     * @return AnonymousResourceCollection
     */
    public function bankAccounts(GetRequest $request, string $id): AnonymousResourceCollection
    {
        return BankAccountResource::collection(
            Client::find($id)->bankAccounts()->filter(BankAccountFilter::make($request))->with(['bank'])->get()
        );
    }

    /**
     * Client accounts.
     *
     * @param GetRequest $request
     * @param string $id
     * @return AnonymousResourceCollection
     */
    public function accounts(GetRequest $request, string $id): AnonymousResourceCollection
    {
        return AccountResource::collection(
            Client::find($id)->accounts()->with(['bank'])->get()
        );
    }

    /**
     * Client concepts.
     *
     * @param GetRequest $request
     * @param string $id
     * @return AnonymousResourceCollection
     */
    public function concepts(GetRequest $request, string $id): AnonymousResourceCollection
    {
        return ConceptResource::collection(
            Client::find($id)->concepts()->get()
        );
    }

    /**
     * Attach concept relationship.
     *
     * @param GetRequest $request
     * @param string $id
     * @return Response
     */
    public function addConcept(GetRequest $request, string $id): Response
    {
        Client::find($id)->concepts()->attach($request['concept_id']);
        return response()->noContent();
    }

    /**
     * Detach concept relationship.
     *
     * @param GetRequest $request
     * @param string $id
     * @return Response
     */
    public function deleteConcept(GetRequest $request, string $id): Response
    {
        Client::find($id)->concepts()->detach($request['concept_id']);
        return response()->noContent();
    }

    /**
     * Visible accounts for a promoter.
     *
     * @param GetRequest $request
     * @param int $id
     * @return AnonymousResourceCollection
     */
    public function promoterAccounts(GetRequest $request, $id): AnonymousResourceCollection
    {
        $validatedData = $request->validate([
            'promoter_id' => 'required|uuid|exists:users,id',
        ]);

        $client = Client::find($id);

        return AccountResource::collection(
            $client->promoterAccounts()->wherePivot('promoter_id', $validatedData['promoter_id'])->get()
        );
    }

    /**
     * Promoters.
     *
     * @param GetRequest $request
     * @param int $id
     * @return AnonymousResourceCollection
     */
    public function promoters(GetRequest $request, $id): AnonymousResourceCollection
    {
        $client = Client::with('user.promoters')->find($id);
        $promoters = optional($client->user)->promoters ?? collect();
        return UserResource::collection($promoters);
    }

    /**
     * Store visible accounts for a promoter.
     *
     * @param Request $request
     * @param string $id
     * @return Response
     */
    public function syncPromoterAccounts(Request $request, string $id): Response
    {
        $validatedData = $request->validate([
            'promoter_id' => 'required|uuid|exists:users,id',
            'accounts' => 'required|array',
            'accounts.*' => 'exists:accounts,id',
        ]);

        $client = Client::findOrFail($id);

        $client->promoterAccounts()->sync(collect($validatedData['accounts'])->mapWithKeys(function ($accountId) use ($validatedData) {
            return [$accountId => ['promoter_id' => $validatedData['promoter_id']]];
        })->toArray());

        return response()->noContent();
    }

    /**
     * Add a fee.
     *
     * @param Request $request
     * @param string $id
     * @return FeeResource
     */
    public function addFee(Request $request, string $id): FeeResource
    {
        $client = Client::find($id);

        $fee = Fee::create([
            'description' => $request['description'],
            'type' => $request['type'],
            'value' => $request['value'],
            'commissioner_account_id' => $request['commissioner_account_id'],
        ]);

        $client->fees()->save($fee);

        return new FeeResource($fee);
    }

    /**
     * Updates a fee.
     *
     * @param Request $request
     * @param string $clientId
     * @param string $feeId
     * @return FeeResource
     */
    public function updateFee(Request $request, string $clientId, string $feeId): FeeResource
    {
        $client = Client::find($clientId);

        $fee = $client->fees()->where('id', $feeId)->first();

        $fee->update([
            'description' => $request['description'],
            'type' => $request['type'],
            'value' => $request['value'],
            'commissioner_account_id' => $request['commissioner_account_id'],
        ]);

        return new FeeResource($fee);
    }

    /**
     * Get fee.
     *
     * @param Request $request
     * @param string $id
     * @return FeeResource|JsonResponse
     */
    public function fee(Request $request, string $id): FeeResource|JsonResponse
    {
        $fee = Client::find($id)->fees()->first();
        return $fee ? new FeeResource($fee) : $this->null();
    }

    /**
     * Get account templates.
     */
    public function templates(GetRequest $request, $id): AnonymousResourceCollection
    {
        return TemplateResource::collection(
            Template::with('fees')->whereHas('account.client', function (Builder $builder) use ($id) {
                return $builder->where('id', $id);
            })->get()
        );
    }
}
