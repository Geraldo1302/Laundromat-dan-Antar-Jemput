<?php

namespace App\Http\Resources;

use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Service */
class ServiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'unit' => $this->unit->value,
            'unit_label' => $this->unit->label(),
            'price' => $this->price,
            'estimated_hours' => $this->estimated_hours,
            'description' => $this->description,
            'is_active' => $this->is_active,
        ];
    }
}
