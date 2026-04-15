<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Filters\API\V1\Industry\CreditCycleFilter;
use App\Http\Filters\API\V1\Industry\IndustryFilter;
use App\Http\Requests\API\V1\Industry\CreateRequest;
use App\Http\Requests\API\V1\Industry\DeleteRequest;
use App\Http\Requests\API\V1\Industry\GetRequest;
use App\Http\Requests\API\V1\Industry\UpdateRequest;
use App\Http\Resources\API\V1\Concept\ConceptResource;
use App\Http\Resources\API\V1\Industry\IndustryCreditCycleResource;
use App\Http\Resources\API\V1\Industry\IndustryCreditTransactionResource;
use App\Http\Resources\API\V1\Industry\IndustryResource;
use App\Models\Industry;
use App\Models\IndustryCreditTransaction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class IndustryController extends Controller
{
    /**
     * Get all industries.
     *
     * @param IndustryFilter $filter
     * @return AnonymousResourceCollection
     */
    public function index(IndustryFilter $filter): AnonymousResourceCollection
    {
        $request = $filter->getRequest();
        $user = $request->user();

        if (! empty($request['query'])) {
            return IndustryResource::collection(
                Industry::search($request['query'])->query(function (Builder $builder) use ($request, $user) {
                    return IndustryFilter::make($request)
                        ->apply($builder)
                        ->when($user?->hasRole('promoter'), function ($query) use ($user) {
                            $query->whereHas('companies', function ($companyQuery) use ($user) {
                                $companyQuery->whereIn('id', $user->companies()->pluck('id'));
                            });
                        })
                        ->distinct();
                })->paginate($filter->paginate())
            );
        }

        return IndustryResource::collection(
            Industry::filter($filter)
                ->when($user?->hasRole('promoter'), function ($query) use ($user) {
                    $query->whereHas('companies', function ($companyQuery) use ($user) {
                        $companyQuery->whereIn('id', $user->companies()->pluck('id'));
                    });
                })
                ->paginate($filter->paginate())
        );
    }

    /**
     * Get industry by ID.
     *
     * @param GetRequest $request
     * @param string $id
     * @return IndustryResource
     */
    public function get(GetRequest $request, string $id): IndustryResource
    {
        return new IndustryResource(Industry::find($id));
    }

    /**
     * Creates an industry.
     *
     * @param CreateRequest $request
     * @return IndustryResource
     */
    public function store(CreateRequest $request): IndustryResource
    {
        return new IndustryResource(Industry::create($request->validated()));
    }

    /**
     * Updates an industry.
     *
     * @param UpdateRequest $request
     * @param string $id
     * @return IndustryResource
     */
    public function update(UpdateRequest $request, string $id): IndustryResource
    {
        return new IndustryResource(Industry::updateOrCreate([
            'id' => $id,
        ], $request->validated()));
    }

    /**
     * Deletes an industry.
     *
     * @param DeleteRequest $request
     * @param string $id
     * @return Response
     */
    public function delete(DeleteRequest $request, string $id): Response
    {
        $user = Industry::find($id);

        $user->delete();

        return response()->noContent();
    }

    /**
     * Industry concepts.
     *
     * @param GetRequest $request
     * @param string $id
     * @return AnonymousResourceCollection
     */
    public function concepts(GetRequest $request, string $id): AnonymousResourceCollection
    {
        return ConceptResource::collection(
            Industry::find($id)->concepts()->get()
        );
    }

    /**
     * Industry credit cycles.
     *
     * @param CreditCycleFilter $filter
     * @param string $id
     * @return AnonymousResourceCollection
     */
    public function creditCycles(CreditCycleFilter $filter, string $id): AnonymousResourceCollection
    {
        return IndustryCreditCycleResource::collection(
            Industry::findOrFail($id)
                ->creditCycles()
                ->filter($filter)
                ->orderByDesc('period')
                ->paginate($filter->paginate())
        );
    }

    /**
     * Industry credit transactions.
     *
     * @param GetRequest $request
     * @param string $id
     * @return AnonymousResourceCollection
     */
    public function creditTransactions(GetRequest $request, string $id): AnonymousResourceCollection
    {
        return IndustryCreditTransactionResource::collection(
            IndustryCreditTransaction::where('industry_id', $id)
                ->with('cycle')
                ->orderByDesc('created_at')
                ->paginate($request->input('per_page', 50))
        );
    }

}
