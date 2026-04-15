<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Filters\API\V1\Invitation\InvitationFilter;
use App\Http\Requests\API\V1\Invitation\CreateRequest;
use App\Http\Requests\API\V1\Invitation\ResendRequest;
use App\Http\Resources\API\V1\Invitation\InvitationResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class InvitationController extends Controller
{
    /**
     * Get all invitations (paginated).
     *
     * @param InvitationFilter $filter
     * @return AnonymousResourceCollection
     */
    public function index(InvitationFilter $filter): AnonymousResourceCollection
    {
        $request = $filter->getRequest();
        if (!empty($request['query'])) {
            return InvitationResource::collection(Invitation::search($request['query'])->paginate(
                $filter->paginate()
            ));
        }
        return InvitationResource::collection(
            Invitation::filter($filter)->paginate($filter->paginate())
        );
    }

    /**
     * Send invitation.
     *
     * @param CreateRequest $request
     * @return Response
     */
    public function store(CreateRequest $request): Response
    {
        $invitation = Invitation::firstWhere(['email' => $request['email']]);

        if (is_null($invitation)) {
            $invitation = new Invitation();
            $invitation->email = $request['email'];
            $invitation->role = $request['role'];
            $invitation->generateInvitationToken();
            $invitation->save();
        }

        return response()->noContent();
    }

    /**
     * Resend invitation.
     *
     * @param ResendRequest $request
     * @return Response
     */
    public function resend(ResendRequest $request): Response
    {
        $invitation = Invitation::find($request['id']);
        $invitation->notify(new InvitationNotification());
        return response()->noContent();
    }
}
