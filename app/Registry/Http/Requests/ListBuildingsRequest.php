<?php

namespace App\Registry\Http\Requests;

use App\Registry\Models\Building;
use App\Support\Api\ListRequest;

/**
 * A page of the buildings of a condominium, all of them or the ones with a status.
 */
class ListBuildingsRequest extends ListRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'status' => ['sometimes', 'in:' . implode(',', Building::STATUSES)],
        ];
    }
}
