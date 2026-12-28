<?php

namespace App\Billing\Http\Resources;

use App\Billing\Models\Fund;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The query of the fund must sum its movements as `balance`.
 *
 * @mixin Fund
 */
class FundResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'                   => $this->id,
            'name'                 => $this->name,
            'type'                 => $this->type,
            'monthly_contribution' => $this->monthly_contribution,
            'accounting_code'      => $this->accounting_code,
            'is_active'            => $this->is_active,
            'balance'              => $this->balance ?? '0.00',
        ];
    }
}
