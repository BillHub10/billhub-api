<?php

namespace App\Http\Resources\API\V1\HelpDesk;

use App\Http\Resources\API\V1\Assignment\AssignmentResource;
use App\Http\Resources\API\V1\User\UserResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class HelpDeskResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'is_active' => $this->is_active,
            'updated_at' => $this->updated_at,
            'promoters_count' => $this->whenCounted('promoters'),
            'promoters' => UserResource::collection($this->whenLoaded('promoters')),
            'assignments' => AssignmentResource::collection($this->whenLoaded('assignments')),
            'user' => new UserResource($this->whenLoaded('user')),
        ];
    }
}
