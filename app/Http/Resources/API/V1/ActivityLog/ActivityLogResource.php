<?php

namespace App\Http\Resources\API\V1\ActivityLog;

use App\Http\Resources\API\V1\User\UserResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ActivityLogResource extends JsonResource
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
            'description' => __("common.{$this->description}"),
            'event' => $this->event,
            'properties' => $this->properties,
            'created_at' => $this->created_at,
            'causer' => new UserResource($this->whenLoaded('causer'))
        ];
    }
}
