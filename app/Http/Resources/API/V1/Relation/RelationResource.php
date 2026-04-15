<?php

namespace App\Http\Resources\API\V1\Relation;

use App\Http\Resources\API\V1\Client\ClientResource;
use App\Http\Resources\API\V1\User\UserResource;
use App\Models\Client;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RelationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array|null
     */
    public function toArray(Request $request): ?array
    {
        if (is_null($this->resource)) {
            return null;
        }

        return [
            'id' => $this->id,
            'commission_type' => $this->commission_type,
            'commission_value' => $this->commission_value,
            'commission_base' => $this->commission_base,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'buyer' => $this->whenLoaded('buyer', function () {
                $buyer = $this->buyer;
                return $buyer instanceof User
                    ? new UserResource($buyer)
                    : ($buyer instanceof Client
                        ? new ClientResource($buyer)
                        : null);
            }),
            'seller' => $this->whenLoaded('seller', fn() => new UserResource($this->seller)),
        ];
    }
}
