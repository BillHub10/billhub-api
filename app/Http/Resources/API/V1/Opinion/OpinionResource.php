<?php

namespace App\Http\Resources\API\V1\Opinion;

use App\Http\Resources\API\V1\Company\CompanyResource;
use App\Http\Resources\API\V1\Document\DocumentResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OpinionResource extends JsonResource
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
            'folio' => $this->folio,
            'rfc' => $this->rfc,
            'due_since' => $this->due_since,
            'reviewed_at' => $this->reviewed_at,
            'status' => $this->status,
            'company' => new CompanyResource($this->whenLoaded('company')),
            'document' => new DocumentResource($this->whenLoaded('document')),
        ];
    }
}
