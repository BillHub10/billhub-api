<?php

namespace App\Http\Resources\API\V1\SAT;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class Article69BResource extends JsonResource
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
            'status' => $this->status,
            'sat_presumption_office' => $this->sat_presumption_office,
            'sat_presumption_published_at' => $this->sat_presumption_published_at,
            'dof_presumption_office' => $this->dof_presumption_office,
            'dof_presumption_published_at' => $this->dof_presumption_published_at,
            'sat_disproved_office' => $this->sat_disproved_office,
            'sat_disproved_published_at' => $this->sat_disproved_published_at,
            'dof_disproved_office' => $this->dof_disproved_office,
            'dof_disproved_published_at' => $this->dof_disproved_published_at,
            'sat_definitive_office' => $this->sat_definitive_office,
            'sat_definitive_published_at' => $this->sat_definitive_published_at,
            'dof_definitive_office' => $this->dof_definitive_office,
            'dof_definitive_published_at' => $this->dof_definitive_published_at,
            'sat_favorable_judgment_office' => $this->sat_favorable_judgment_office,
            'sat_favorable_judgment_published_at' => $this->sat_favorable_judgment_published_at,
            'dof_favorable_judgment_office' => $this->dof_favorable_judgment_office,
            'dof_favorable_judgment_published_at' => $this->dof_favorable_judgment_published_at,
            'file_updated_at' => $this->file_updated_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
