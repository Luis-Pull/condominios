<?php

namespace App\Billing\Http\Resources;

use App\Billing\Models\FundMovement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin FundMovement
 */
class FundMovementResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'movement_no' => $this->movement_no,
            'type'        => $this->type,
            'amount'      => $this->amount,
            'occurred_on' => $this->occurred_on->toDateString(),
            'period_id'   => $this->period_id,
            'description' => $this->description,
        ];
    }
}
