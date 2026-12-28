<?php

namespace App\Registry\Http\Requests;

use App\Registry\Models\CommonArea;
use App\Support\Api\ListRequest;

/**
 * A page of the common areas of a condominium, all of them or the ones that the filters choose.
 */
class ListCommonAreasRequest extends ListRequest
{
    /**
     * The areas of the whole condominium.
     */
    public const string SCOPE_SITE = 'site';

    /**
     * The areas of a building, whichever it is.
     */
    public const string SCOPE_BUILDING = 'building';

    public const array SCOPES = [self::SCOPE_SITE, self::SCOPE_BUILDING];

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'building_id' => ['sometimes', 'integer'],
            'scope'       => ['sometimes', 'in:' . implode(',', self::SCOPES)],
            'status'      => ['sometimes', 'in:' . implode(',', CommonArea::STATUSES)],
        ];
    }
}
