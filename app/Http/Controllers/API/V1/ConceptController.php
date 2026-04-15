<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Filters\API\V1\Concept\ConceptFilter;
use App\Http\Requests\API\V1\Concept\CreateRequest;
use App\Http\Requests\API\V1\Concept\DeleteRequest;
use App\Http\Requests\API\V1\Concept\GetRequest;
use App\Http\Requests\API\V1\Concept\UpdateRequest;
use App\Http\Resources\API\V1\Concept\ConceptResource;
use App\Http\Resources\API\V1\Industry\IndustryResource;
use App\Models\Concept;
use App\Models\Industry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ConceptController extends Controller
{
    /**
     * Get all concepts.
     *
     * @param ConceptFilter $filter
     * @return AnonymousResourceCollection
     */
    public function index(ConceptFilter $filter): AnonymousResourceCollection
    {
        $request = $filter->getRequest();

        if (!empty($request['query'])) {
            return ConceptResource::collection(
                Concept::search($request['query'])->query(function (Builder $builder) use ($request) {
                    return ConceptFilter::make($request)
                        ->apply($builder);
                })->paginate($filter->paginate())
            );
        }

        return ConceptResource::collection(
            Concept::filter($filter)
                ->paginate($filter->paginate())
        );
    }

    /**
     * Get concept by ID.
     *
     * @param GetRequest $request
     * @param string $id
     * @return ConceptResource
     */
    public function get(GetRequest $request, string $id): ConceptResource
    {
        return new ConceptResource(Concept::find($id));
    }

    /**
     * Creates a symbol.
     *
     * @param CreateRequest $request
     * @return ConceptResource
     */
    public function store(CreateRequest $request): ConceptResource
    {
        return new ConceptResource(Concept::create($request->validated()));
    }

    /**
     * Updates a concept.
     *
     * @param UpdateRequest $request
     * @param string $id
     * @return ConceptResource
     */
    public function update(UpdateRequest $request, string $id): ConceptResource
    {
        return new ConceptResource(Concept::updateOrCreate([
            'id' => $id,
        ], $request->validated()));
    }

    /**
     * Deletes a concept.
     *
     * @param DeleteRequest $request
     * @param string $id
     * @return Response
     */
    public function delete(DeleteRequest $request, string $id): Response
    {
        $user = Concept::find($id);

        $user->delete();

        return response()->noContent();
    }

    /**
     * Concept industry.
     *
     * @param GetRequest $request
     * @param string $id
     * @return AnonymousResourceCollection
     */
    public function industries(GetRequest $request, string $id): AnonymousResourceCollection
    {
        return IndustryResource::collection(
            Industry::find($id)->concepts()->get()
        );
    }
}
