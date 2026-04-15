<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Filters\API\V1\Branch\BranchFilter;
use App\Http\Requests\API\V1\Branch\CreateRequest;
use App\Http\Requests\API\V1\Branch\DeleteRequest;
use App\Http\Requests\API\V1\Branch\GetRequest;
use App\Http\Requests\API\V1\Branch\UpdateRequest;
use App\Http\Resources\API\V1\Branch\BranchResource;
use App\Models\Branch;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class BranchController extends Controller
{
    /**
     * Get all branches.
     *
     * @param BranchFilter $filter
     * @return AnonymousResourceCollection
     */
    public function index(BranchFilter $filter): AnonymousResourceCollection
    {
        $request = $filter->getRequest();
        $all = $request->boolean('all');
        if (! empty($request['query'])) {
            return BranchResource::collection(
                Branch::search($request['query'])->paginate($filter->paginate())
            );
        }

        if ($all) {
            return BranchResource::collection(Branch::all());
        }

        return BranchResource::collection(Branch::filter($filter)->paginate($filter->paginate()));
    }

    /**
     * Get branch by ID.
     *
     * @param GetRequest $request
     * @return BranchResource
     */
    public function get(GetRequest $request): BranchResource
    {
        return new BranchResource(Branch::find($request['id']));
    }

    /**
     * Creates a branch.
     *
     * @param CreateRequest $request
     * @return BranchResource
     */
    public function store(CreateRequest $request): BranchResource
    {
        $branch = Branch::create($request->validated());
        return new BranchResource($branch);
    }

    /**
     * Updates a branch.
     *
     * @param UpdateRequest $request
     * @return BranchResource
     */
    public function update(UpdateRequest $request): BranchResource
    {
        $branch = Branch::updateOrCreate([
            'id' => $request['id'],
        ], $request->validated());
        return new BranchResource($branch);
    }

    /**
     * Deletes a branch.
     *
     * @param DeleteRequest $request
     * @return Response
     */
    public function delete(DeleteRequest $request): Response
    {
        Branch::find($request['id'])->delete();
        return response()->noContent();
    }
}
