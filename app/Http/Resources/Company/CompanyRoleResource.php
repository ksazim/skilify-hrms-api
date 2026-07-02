<?php

namespace App\Http\Resources\Company;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CompanyRoleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'department_name' => $this->department?->name,
            'department_id' => $this->department?->id,
            'details' => $this->details,
            'abbreviation' => $this->abbreviation,
            'hierarchy' => $this->hierarchy,
            'status' => $this->status
        ];
    }
}
