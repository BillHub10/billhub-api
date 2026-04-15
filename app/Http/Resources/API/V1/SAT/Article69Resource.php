<?php

namespace App\Http\Resources\API\V1\SAT;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class Article69Resource extends JsonResource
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
            'rfc' => $this->rfc,
            'name' => $this->name,
            'person_type' => $this->person_type,
            'status' => $this->status,
            'published_at' => $this->published_at,
            'state' => $this->state,
            'file_updated_at' => $this->file_updated_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
