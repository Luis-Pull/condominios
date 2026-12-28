<?php

namespace App\Registry\Http\Requests;

use App\Registry\Models\Unit;
use App\Support\Api\ListRequest;

/**
 * A page of the units of a condominium, all of them or the ones that match every filter.
 */
class ListUnitsRequest extends ListRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'building_id' => ['sometimes', 'integer'],
            'type'        => ['sometimes', 'in:' . implode(',', Unit::TYPES)],
            'status'      => ['sometimes', 'in:' . implode(',', Unit::STATUSES)],
            'code'        => ['sometimes', 'string', 'max:255'],
        ];
    }
}
