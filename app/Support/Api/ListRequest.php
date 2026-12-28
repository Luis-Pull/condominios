<?php

namespace App\Support\Api;

use Illuminate\Foundation\Http\FormRequest;

/**
 * A page of a list. A list with filters extends it and adds their rules.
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
