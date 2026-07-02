<?php

namespace App\Http\Resources\Company;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CompanyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'name' => $this->name,
            'legal_name' => $this->legal_name,
            'industry' => $this->industry,
            'founded_year' => $this->founded_year,
            'company_size' => $this->company_size,
            'email' => $this->email,
            'branch_count' => $this->branches->count(),
            'department_count' => $this->departments->count(),
            'role_count' => $this->roles->count(),
            'phone' => $this->phone,
            'fax' => $this->fax,
            'website' => $this->website,
            'address' => $this->address,
            'city' => $this->city,
            'state' => $this->state,
            'country' => $this->country,
            'postal_code' => $this->postal_code,
            'registration_no' => $this->registration_no,
            'tax_id' => $this->tax_id,
            'bin' => $this->bin,
            'logo' => $this->logo,
            'brand_color' => $this->brand_color,
            'description' => $this->description,
            'status' => $this->status
        ];
    }
}
