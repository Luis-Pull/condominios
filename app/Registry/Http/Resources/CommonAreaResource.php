<?php

namespace App\Registry\Http\Resources;

use App\Registry\Models\CommonArea;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin CommonArea
 */
class CommonAreaResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'name'        => $this->name,
            'building_id' => $this->building_id,
            'status'      => $this->status,
        ];
    }
}
