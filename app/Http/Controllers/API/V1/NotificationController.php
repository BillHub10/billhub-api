<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Filters\API\V1\Notification\NotificationFilter;
use App\Http\Requests\API\V1\Notification\AllReadRequest;
use App\Http\Requests\API\V1\Notification\DeleteRequest;
use App\Http\Requests\API\V1\Notification\ReadRequest;
use App\Http\Resources\API\V1\Notification\NotificationResource;
use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class NotificationController extends Controller
{
    /**
     * Get all notifications.
     *
     * @param NotificationFilter $filter
     * @return AnonymousResourceCollection
     */
    public function index(NotificationFilter $filter): AnonymousResourceCollection
    {
        return NotificationResource::collection(
            Notification::filter($filter)->paginate($filter->paginate())
        );
    }

    /**
     * Mark notification as read.
     *
     * @param ReadRequest $request
     * @param string $id
     * @return JsonResponse
     */
    public function read(ReadRequest $request, string $id): JsonResponse
    {
        Notification::find($id)->markAsRead();
        return $this->ok();
    }

    /**
     * Mark all notifications as read.
     *
     * @param AllReadRequest $request
     * @return JsonResponse
     */
    public function allRead(AllReadRequest $request): JsonResponse
    {
        $request->user()->unreadNotifications->markAsRead();
        return $this->ok();
    }

    /**
     * Deletes a notification.
     *
     * @param DeleteRequest $request
     * @param string $id
     * @return JsonResponse
     */
    public function delete(DeleteRequest $request, string $id): JsonResponse
    {
        $user = Notification::find($id);

        $user->delete();

        return $this->ok();
    }
}
