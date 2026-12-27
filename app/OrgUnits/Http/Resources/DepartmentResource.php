<?php

namespace App\OrgUnits\Http\Resources;

use App\OrgUnits\Models\Department;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Department
 */
class DepartmentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'      => $this->id,
            'site_id' => $this->site_id,
            'name'    => $this->name,
            'slug'    => $this->slug,
        ];
    }
}
