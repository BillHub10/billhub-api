<?php

namespace App\Http\Resources\API\V1\Assignment;

use App\Http\Resources\API\V1\Company\CompanyResource;
use App\Http\Resources\API\V1\Concept\ConceptResource;
use App\Http\Resources\API\V1\HelpDesk\HelpDeskResource;
use App\Http\Resources\API\V1\User\UserResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AssignmentResource extends JsonResource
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
            'companies_count' => $this->whenCounted('companies'),
            'users_count' => $this->whenCounted('users'),
            'help_desks' => HelpDeskResource::collection($this->whenLoaded('helpDesks')),
            'companies' => CompanyResource::collection($this->whenLoaded('companies')),
            'users' => UserResource::collection($this->whenLoaded('users')),
            'concepts' => ConceptResource::collection($this->whenLoaded('concepts')),
        ];
    }
}
