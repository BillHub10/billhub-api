<?php

namespace App\Http\Resources\API\V1\Concept;

use App\Http\Resources\API\V1\Industry\IndustryResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ConceptResource extends JsonResource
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
            'microsip_id' => $this->microsip_id,
            'sat_id' => $this->sat_id,
            'description' => $this->description,
            'um' => $this->um,
            'industry' => new IndustryResource($this->whenLoaded('industry')),
            'pivot' => $this->whenPivotLoaded('bill_concept', $this->pivot),
        ];
    }
}
