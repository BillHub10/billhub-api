<?php

namespace App\Http\Resources\API\V1\Client;

use App\Http\Resources\API\V1\Account\AccountResource;
use App\Http\Resources\API\V1\Assignment\AssignmentResource;
use App\Http\Resources\API\V1\City\CityResource;
use App\Http\Resources\API\V1\Company\CompanyResource;
use App\Http\Resources\API\V1\Country\CountryResource;
use App\Http\Resources\API\V1\Fee\FeeResource;
use App\Http\Resources\API\V1\HelpDesk\HelpDeskResource;
use App\Http\Resources\API\V1\Industry\IndustryResource;
use App\Http\Resources\API\V1\State\StateResource;
use App\Http\Resources\API\V1\User\UserResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClientResource extends JsonResource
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
            'client_number' => $this->client_number,
            'type' => $this->type,
            'name' => $this->name,
            'lastname' => $this->lastname,
            'alias' => $this->alias,
            'email' => $this->email,
            'mobile' => $this->mobile,
            'rfc' => $this->rfc,
            'address' => $this->address,
            'address_2' => $this->address_2,
            'is_active' => $this->is_active,
            'accounts' => AccountResource::collection($this->whenLoaded('accounts')),
            'assignments' => AssignmentResource::collection($this->whenLoaded('assignments')),
            'user' => new UserResource($this->whenLoaded('user')),
            'help_desks' => HelpDeskResource::collection($this->whenLoaded('helpDesks')),
            'industry' => new IndustryResource($this->whenLoaded('industry')),
            'country' => new CountryResource($this->whenLoaded('country')),
            'state' => new StateResource($this->whenLoaded('state')),
            'city' => new CityResource($this->whenLoaded('city')),
            'company' => new CompanyResource($this->whenLoaded('company')),
            'fees' => FeeResource::collection($this->whenLoaded('fees')),
        ];
    }
}
