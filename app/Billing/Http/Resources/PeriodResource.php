<?php

namespace App\Billing\Http\Resources;

use App\Billing\Models\Period;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Period
 */
class PeriodResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'year'         => $this->year,
            'month'        => $this->month,
            'starts_on'    => $this->starts_on->toDateString(),
            'ends_on'      => $this->ends_on->toDateString(),
            'due_on'       => $this->due_on->toDateString(),
            'status'       => $this->status,
            'issued_at'    => $this->issued_at,
            'closed_at'    => $this->closed_at,
            'approved_at'  => $this->approved_at,
            'published_at' => $this->published_at,
        ];
    }
}
