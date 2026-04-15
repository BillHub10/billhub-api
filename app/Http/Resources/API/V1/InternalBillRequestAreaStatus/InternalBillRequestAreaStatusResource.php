<?php

namespace App\Http\Resources\API\V1\InternalBillRequestAreaStatus;

use App\Http\Resources\API\V1\Area\AreaResource;
use App\Http\Resources\API\V1\InternalBillRequest\InternalBillRequestResource;
use App\Http\Resources\API\V1\Status\StatusResource;
use App\Http\Resources\API\V1\User\UserResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InternalBillRequestAreaStatusResource extends JsonResource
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
            'internal_bill_request' => new InternalBillRequestResource($this->whenLoaded('internalBillRequest')),
            'area' => new AreaResource($this->whenLoaded('area')),
            'status' => new StatusResource($this->whenLoaded('status')),
            'user' => new UserResource($this->whenLoaded('user')),
            'assigned_user' => new UserResource($this->whenLoaded('assignedUser')),
            'completed_by' => new UserResource($this->whenLoaded('completedBy')),
            'is_active' => $this->is_active,
            'started_at' => $this->started_at,
            'ended_at' => $this->ended_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
