<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Filters\API\V1\HelpDesk\HelpDeskFilter;
use App\Http\Requests\API\V1\HelpDesk\CreateRequest;
use App\Http\Requests\API\V1\HelpDesk\DeleteRequest;
use App\Http\Requests\API\V1\HelpDesk\GetRequest;
use App\Http\Requests\API\V1\HelpDesk\UpdateRequest;
use App\Http\Resources\API\V1\Assignment\AssignmentResource;
use App\Http\Resources\API\V1\Client\ClientResource;
use App\Http\Resources\API\V1\HelpDesk\HelpDeskResource;
use App\Http\Resources\API\V1\User\UserResource;
use App\Models\Client;
use App\Models\HelpDesk;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class HelpDeskController extends Controller
{
    /**
     * Get all help desks.
     *
     * @param HelpDeskFilter $filter
     * @return AnonymousResourceCollection
     */
    public function index(HelpDeskFilter $filter): AnonymousResourceCollection
    {
        $request = $filter->getRequest();
        if (! empty($request['query'])) {
            return HelpDeskResource::collection(
                HelpDesk::search($request['query'])->query(function (Builder $builder) {
                    return $builder
                        ->with(['assignments', 'user']);
                })->paginate($filter->paginate())
            );
        }
        return HelpDeskResource::collection(
            HelpDesk::filter($filter)
                ->with(['assignments', 'user'])
                ->paginate($filter->paginate())
        );
    }

    /**
     * Get help desk by ID.
     *
     * @param GetRequest $request
     * @return HelpDeskResource
     */
    public function get(GetRequest $request): HelpDeskResource
    {
        return new HelpDeskResource(HelpDesk::with(['assignments', 'user'])->find($request['id']));
    }

    /**
     * Creates a help desk.
     *
     * @param CreateRequest $request
     * @return HelpDeskResource
     */
    public function store(CreateRequest $request): HelpDeskResource
    {
        return new HelpDeskResource(
            HelpDesk::create($request->validated())
        );
    }

    /**
     * Updates a help desk.
     *
     * @param UpdateRequest $request
     * @return HelpDeskResource
     */
    public function update(UpdateRequest $request): HelpDeskResource
    {
        return new HelpDeskResource(
            HelpDesk::updateOrCreate([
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
        $helpDesk = HelpDesk::find($request['id']);
        $helpDesk->delete();
        return response()->noContent();
    }

    /**
     * Assignments.
     *
     * @param GetRequest $request
     * @param string $id
     * @return AnonymousResourceCollection
     */
    public function assignments(GetRequest $request, string $id): AnonymousResourceCollection
    {
        return AssignmentResource::collection(
            HelpDesk::find($id)->assignments()->get()
        );
    }

    /**
     * Sync assignments.
     *
     * @param GetRequest $request
     * @param string $id
     * @return Response
     */
    public function syncAssignments(GetRequest $request, string $id): Response
    {
        HelpDesk::find($id)->assignments()->sync($request['assignments']);
        return response()->noContent();
    }

    /**
     * Users.
     *
     * @param GetRequest $request
     * @param string $id
     * @return AnonymousResourceCollection
     */
    public function users(GetRequest $request, string $id): AnonymousResourceCollection
    {
        return UserResource::collection(
            HelpDesk::find($id)->users()->get()
        );
    }
}
