<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Filters\API\V1\Assignment\AssignmentFilter;
use App\Http\Requests\API\V1\Assignment\CreateRequest;
use App\Http\Requests\API\V1\Assignment\DeleteRequest;
use App\Http\Requests\API\V1\Assignment\GetRequest;
use App\Http\Requests\API\V1\Assignment\UpdateRequest;
use App\Http\Resources\API\V1\Assignment\AssignmentResource;
use App\Http\Resources\API\V1\Client\ClientResource;
use App\Models\Assignment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class AssignmentController extends Controller
{
    /**
     * Get all help desks.
     *
     * @param AssignmentFilter $filter
     * @return AnonymousResourceCollection
     */
    public function index(AssignmentFilter $filter): AnonymousResourceCollection
    {
        $request = $filter->getRequest();
        if (! empty($request['query'])) {
            return AssignmentResource::collection(
                Assignment::search($request['query'])->query(function (Builder $builder) {
                    return $builder->withCount([
                        'users',
                        'companies',
                    ]);
                })->paginate($filter->paginate())
            );
        }

        return AssignmentResource::collection(
            Assignment::filter($filter)->withCount([
                'users',
                'companies',
            ])->paginate($filter->paginate())
        );
    }

    /**
     * Get help desk by ID.
     *
     * @param GetRequest $request
     * @return AssignmentResource
     */
    public function get(GetRequest $request): AssignmentResource
    {
        return new AssignmentResource(Assignment::with([
            'users',
            'companies',
        ])->withCount([
            'users',
            'companies',
        ])->find($request['id']));
    }

    /**
     * Creates a help desk.
     *
     * @param CreateRequest $request
     * @return AssignmentResource
     */
    public function store(CreateRequest $request): AssignmentResource
    {
        return new AssignmentResource(
            Assignment::create($request->validated())
        );
    }

    /**
     * Updates a help desk.
     *
     * @param UpdateRequest $request
     * @return AssignmentResource
     */
    public function update(UpdateRequest $request): AssignmentResource
    {
        return new AssignmentResource(
            Assignment::updateOrCreate([
                'id' => $request['id'],
            ], $request->validated())
        );
    }

    /**
     * Deletes a help desk.
     *
     * @param DeleteRequest $request
     * @return Response
     */
    public function delete(DeleteRequest $request): Response
    {
        $helpDesk = Assignment::find($request['id']);
        $helpDesk->delete();
        return response()->noContent();
    }

    /**
     * Clients.
     *
     * @param GetRequest $request
     * @param string $id
     * @param string $type
     * @return AnonymousResourceCollection
     */
    public function clients(GetRequest $request, string $id, string $type): AnonymousResourceCollection
    {
        return ClientResource::collection(
            Assignment::find($id)->clients($type)->get()
        );
    }

    /**
     * Companies.
     *
     * @param GetRequest $request
     * @param string $id
     * @return AnonymousResourceCollection
     */
    public function companies(GetRequest $request, string $id): AnonymousResourceCollection
    {
        return ClientResource::collection(
            Assignment::find($id)->companies()->with(['industry'])->get()
        );
    }

    /**
     * Concepts
     *
     * @param GetRequest $request
     * @param $id
     * @return AnonymousResourceCollection
     */
    public function concepts(GetRequest $request, $id): AnonymousResourceCollection
    {
        return ClientResource::collection(
            Assignment::find($id)->concepts()->paginate()
        );
    }

    /**
     * Help desks
     *
     * @param GetRequest $request
     * @param $id
     * @return AnonymousResourceCollection
     */
    public function helpDesks(GetRequest $request, $id): AnonymousResourceCollection
    {
        return ClientResource::collection(
            Assignment::find($id)->helpDesks()->paginate()
        );
    }

    /**
     * Sync client relationship.
     *
     * @param GetRequest $request
     * @param string $id
     * @param string $type
     * @return Response
     */
    public function syncUsers(GetRequest $request, string $id, string $type): Response
    {
        Assignment::find($id)->users()->sync($request['users']);
        return response()->noContent();
    }

    /**
     * Sync company relationship.
     *
     * @param GetRequest $request
     * @param string $id
     * @return Response
     */
    public function syncCompanies(GetRequest $request, string $id): Response
    {
        Assignment::find($id)->companies()->sync($request['companies']);
        return response()->noContent();
    }
}
