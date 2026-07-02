<?php

namespace App\Http\Resources\Company;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DepartmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'company_id' => $this->company_id,
            'branch_id' => $this->branch_id,
            'name' => $this->name,
            'role_count' => $this->roles->count(),
            'details' => $this->details,
            'hierarchy' => $this->hierarchy,
            'status' => $this->status
        ];
    }
}
