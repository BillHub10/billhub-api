<?php

namespace App\Http\Resources\API\V1\DocumentRequest;

use App\Http\Resources\API\V1\Company\CompanyResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DocumentRequestResource extends JsonResource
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
            'description' => __("custom.document_requests.descriptions.$this->description"),
            'expires_at' => $this->expires_at,
            'token' => $this->token,
            'link' => $this->link,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'status' => $this->status,
            'requires' => $this->requires,
            'causer' => $this->whenLoaded('causer'), // FIX
            'company' => new CompanyResource($this->whenLoaded('company')),
        ];
    }
}
