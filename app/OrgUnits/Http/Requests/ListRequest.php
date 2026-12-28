<?php

namespace App\OrgUnits\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * A page of a list of records. The lists of other modules extend it with their filters.
 */
class ListRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            // Without a maximum, the offset of the query could be too big for the database.
            'page'     => ['sometimes', 'integer', 'between:1,1000000'],
            'per_page' => ['sometimes', 'integer', 'between:1,100'],
        ];
    }

    public function perPage(): int
    {
        return $this->integer('per_page', 15);
    }
}
