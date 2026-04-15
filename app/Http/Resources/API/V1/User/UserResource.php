<?php

namespace App\Http\Resources\API\V1\User;

use App\Http\Resources\API\V1\Client\ClientResource;
use App\Http\Resources\API\V1\Company\CompanyResource;
use App\Http\Resources\API\V1\HelpDesk\HelpDeskResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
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
            'internal_id' => $this->internal_id,
            'name' => $this->name,
            'lastname' => $this->lastname,
            'fullname' => $this->fullname,
            'email' => $this->email,
            'mobile' => $this->mobile,
            'image_url' => $this->image_url,
            'tfa' => $this->two_factor_confirmed_at ? 'authenticator' : null,
            'timezone' => $this->timezone,
            'is_active' => $this->is_active,
            'has_delivery_enabled' => $this->has_delivery_enabled,
            'updated_at' => $this->updated_at,
            'roles' => $this->roles->map(function ($role) {
                return $role->name;
            }),
            'client' => new ClientResource($this->whenLoaded('client')),
            'help_desks' => HelpDeskResource::collection($this->whenLoaded('helpDesks')),
            'internal_companies' => CompanyResource::collection($this->whenLoaded('internalCompanies')),
            'promoters' => UserResource::collection($this->whenLoaded('promoters')),
        ];
    }
}
