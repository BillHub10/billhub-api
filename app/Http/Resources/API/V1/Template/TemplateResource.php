<?php

namespace App\Http\Resources\API\V1\Template;

use App\Http\Resources\API\V1\Account\AccountResource;
use App\Http\Resources\API\V1\Fee\FeeResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TemplateResource extends JsonResource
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
            'account' => new AccountResource($this->whenLoaded('account')),
            'name' => $this->name,
            'fees' => FeeResource::collection($this->whenLoaded('fees')),
            'fees_count' => $this->whenCounted('fees'),
        ];
    }
}
