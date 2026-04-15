<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Filters\API\V1\Company\CompanyFilter;
use App\Http\Requests\API\V1\Company\CreateRequest;
use App\Http\Requests\API\V1\Company\DeleteRequest;
use App\Http\Requests\API\V1\Company\GetRequest;
use App\Http\Requests\API\V1\Company\UpdateRequest;
use App\Http\Resources\API\V1\Account\AccountResource;
use App\Http\Resources\API\V1\BankAccount\BankAccountResource;
use App\Http\Resources\API\V1\CashProvider\CashProviderResource;
use App\Http\Resources\API\V1\Company\CompanyResource;
use App\Http\Resources\API\V1\CompanyStatusLog\CompanyStatusLogResource;
use App\Http\Resources\API\V1\Concept\ConceptResource;
use App\Http\Resources\API\V1\Document\DocumentResource;
use App\Http\Resources\API\V1\DocumentRequest\DocumentRequestResource;
use App\Http\Resources\API\V1\InternalBillRequestItem\InternalBillRequestItemResource;
use App\Http\Resources\API\V1\SAT\RegimeResource;
use App\Http\Resources\API\V1\Template\TemplateResource;
use App\Models\Company;
use App\Models\CompanyStatusLog;
use App\Models\Template;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class CompanyController extends Controller
{
    /**
     * Get all companies.
     *
     * @param CompanyFilter $filter
     * @return AnonymousResourceCollection
     */
    public function index(CompanyFilter $filter): AnonymousResourceCollection
    {
        $request = $filter->getRequest();
        $user = $request->user();

        if (! empty($request['query'])) {
            return CompanyResource::collection(
                Company::search($request['query'])->query(function (Builder $builder) use ($request, $user) {
                    return CompanyFilter::make($request)
                        ->apply($builder)
                        ->when($request->boolean('internal') && $user?->hasRole('promoter'), function (Builder $query) use ($user) {
                            return $query->whereIn('id', $user->companies()->pluck('id'));
                        })
                        ->with([
                            'bankAccounts.bank',
                            'client',
                            'industry',
                            'promotersExternal',
                            'directDocuments',
                            'documents',
                            'documentRequest',
                            'latestOpinion',
                            'latestTaxSituationCertificate',
                        ])
                        ->withCount([
                            'client',
                            'industry',
                            'promotersExternal',
                            'documents',
                        ]);
                })->paginate($filter->paginate())
            );
        }

        return CompanyResource::collection(
            Company::filter($filter)
                ->with([
                    'bankAccounts.bank',
                    'client',
                    'industry',
                    'promotersExternal',
                    'directDocuments',
                    'documents',
                    'documentRequest',
                    'latestOpinion',
                    'latestTaxSituationCertificate',
                ])
                ->when($request->boolean('internal') && $user?->hasRole('promoter'), function (Builder $query) use ($user) {
                    return $query->whereIn('id', $user->companies()->pluck('id'));
                })
                ->withCount([
                    'client',
                    'industry',
                    'promotersExternal',
                    'documents',
                ])
                ->paginate($filter->paginate())
        );
    }

    /**
     * Get company by ID.
     *
     * @param GetRequest $request
     * @return CompanyResource
     */
    public function get(GetRequest $request): CompanyResource
    {
        return new CompanyResource(Company::with(['client', 'documentRequest', 'industry'])->find($request['id']));
    }

    /**
     * Creates a transaction.
     *
     * @param CreateRequest $request
     * @return CompanyResource
     */
    public function store(CreateRequest $request): CompanyResource
    {
        return DB::transaction(function () use ($request) {
            $company = Company::create($request->validated());

            if ($request->user()->hasRole('promoter')) {
                $request->user()->companies()->syncWithoutDetaching([$company->id]);
            }

            if ($request->user()->hasRole('leader') && $request->filled('promoter_id')) {
                $promoter = User::find($request->input('promoter_id'));
                $promoter->companies()->syncWithoutDetaching([$company->id]);
            }

            if ($request['regimes']) {
                $company->regimes()->sync($request['regimes']);
            }

            $company->load('documentRequest', 'regimes');

            return new CompanyResource($company);
        });
    }

    /**
     * Updates a transaction.
     *
     * @param UpdateRequest $request
     * @return CompanyResource
     */
    public function update(UpdateRequest $request): CompanyResource
    {
        $company = Company::updateOrCreate([
            'id' => $request['id'],
        ], $request->validated());
        return new CompanyResource($company);
    }

    /**
     * Deletes a transaction.
     *
     * @param DeleteRequest $request
     * @return Response
     */
    public function delete(DeleteRequest $request): Response
    {
        Company::find($request['id'])->delete();
        return response()->noContent();
    }

    /**
     * Approve a company.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function approve(Request $request): JsonResponse
    {
        Company::find($request['id'])->update(['status' => 'approved']);
        return $this->ok();
    }

    /**
     * Reject a company.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function reject(Request $request): JsonResponse
    {
        Company::find($request['id'])->update(['status' => 'rejected']);
        return $this->ok();
    }

    /**
     * Company bank accounts.
     *
     * @param GetRequest $request
     * @param string $id
     * @return AnonymousResourceCollection
     */
    public function bankAccounts(GetRequest $request, string $id): AnonymousResourceCollection
    {
        return BankAccountResource::collection(
            Company::find($id)->bankAccounts()->with(['bank'])->get()
        );
    }

    /**
     * Company accounts.
     *
     * @param GetRequest $request
     * @param string $id
     * @return AnonymousResourceCollection
     */
    public function accounts(GetRequest $request, string $id): AnonymousResourceCollection
    {
        return AccountResource::collection(
            Company::find($id)->accounts()->get()
        );
    }

    /**
     * Company cash providers.
     *
     * @param GetRequest $request
     * @param string $id
     * @return AnonymousResourceCollection
     */
    public function cashProviders(GetRequest $request, string $id): AnonymousResourceCollection
    {
        return CashProviderResource::collection(
            Company::find($id)->cashProviders()->get()
        );
    }

    /**
     * Company concepts.
     *
     * @param GetRequest $request
     * @param string $id
     * @return AnonymousResourceCollection
     */
    public function concepts(GetRequest $request, string $id): AnonymousResourceCollection
    {
        return ConceptResource::collection(
            Company::find($id)->concepts()->get()
        );
    }

    /**
     * Get account templates.
     */
    public function templates(GetRequest $request, $id): AnonymousResourceCollection
    {
        return TemplateResource::collection(
            Template::with('account.client', 'fees.commissionerAccount.client')->whereHas('account.client.company', function (Builder $builder) use ($id) {
                return $builder->where('id', $id);
            })->get()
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
        Company::find($id)->concepts()->attach($request['concept_id']);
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
        Company::find($id)->concepts()->detach($request['concept_id']);
        return response()->noContent();
    }

    /**
     * Sync client relationship.
     *
     * @param GetRequest $request
     * @param string $id
     * @param string $label
     * @return Response
     */
    public function syncAssignments(GetRequest $request, string $id, string $label): Response
    {
        Company::find($id)->assignments()->sync(
            collect($request['assignments'])->mapWithKeys(fn($assignmentId) => [
                $assignmentId => ['label' => $label]
            ])
        );
        return response()->noContent();
    }

    /**
     * Get documents.
     *
     * @param GetRequest $request
     * @param string $id
     * @return AnonymousResourceCollection
     */
    public function documents(GetRequest $request, string $id): AnonymousResourceCollection
    {
        return DocumentResource::collection(Company::find($id)->documents()->get());
    }

    /**
     * Get document requests.
     *
     * @param GetRequest $request
     * @param string $id
     * @return AnonymousResourceCollection
     */
    public function documentRequests(GetRequest $request, string $id): AnonymousResourceCollection
    {
        return DocumentRequestResource::collection(Company::find($id)->documentRequests()->get());
    }

    /**
     * Get status logs.
     *
     * @param GetRequest $request
     * @param string $id
     * @return AnonymousResourceCollection
     */
    public function statusLogs(GetRequest $request, string $id): AnonymousResourceCollection
    {
        return CompanyStatusLogResource::collection(
            CompanyStatusLog::where('company_id', $id)->get()
        );
    }

    /**
     * Get regimes.
     *
     * @param GetRequest $request
     * @param string $id
     * @return AnonymousResourceCollection
     */
    public function regimes(GetRequest $request, string $id): AnonymousResourceCollection
    {
        return RegimeResource::collection(Company::find($id)->regimes()->get());
    }

    /**
     * Items.
     *
     * @param GetRequest $request
     * @param string $id
     * @return AnonymousResourceCollection
     */
    public function internalBillRequestItems(GetRequest $request, string $id): AnonymousResourceCollection
    {
        $company = Company::find($id);

        return InternalBillRequestItemResource::collection(
            $company->internalBillRequestItems()->with(['assignedUser', 'request'])->where('status', 'pending')->get()
        );
    }
}
