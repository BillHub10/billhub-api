<?php

namespace App\Http\Resources\API\V1\City;

use App\Http\Resources\API\V1\State\StateResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CityResource extends JsonResource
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
            'state' => new StateResource($this->whenLoaded('state')),
        ];
    }
}
