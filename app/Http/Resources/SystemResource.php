<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SystemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
         return [
            'value' => $this->id,
            'label' => $this->name ?? $this->employee?->user?->name
        ];
    }
}
