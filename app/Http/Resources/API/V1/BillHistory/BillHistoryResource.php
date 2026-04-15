<?php

namespace App\Http\Resources\API\V1\BillHistory;

use App\Http\Resources\API\V1\Area\AreaResource;
use App\Http\Resources\API\V1\Bill\BillResource;
use App\Http\Resources\API\V1\Status\StatusResource;
use App\Http\Resources\API\V1\User\UserResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BillHistoryResource extends JsonResource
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
            'bill' => new BillResource($this->whenLoaded('bill')),
            'user' => new UserResource($this->whenLoaded('user')),
            'area' => new AreaResource($this->whenLoaded('area')),
            'notes' => $this->notes,
            'status' => new StatusResource($this->whenLoaded('status')),
            'assigned_at' => $this->assigned_at,
            'released_at' => $this->released_at,
        ];
    }
}
