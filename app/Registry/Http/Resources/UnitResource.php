<?php

namespace App\Registry\Http\Resources;

use App\Registry\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Unit
 */
class UnitResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'code'           => $this->code,
            'type'           => $this->type,
            'floor'          => $this->floor,
            'status'         => $this->status,
            'building'       => $this->building?->only(['id', 'name']),
            'parent_unit_id' => $this->parent_unit_id,
        ];
    }
}
