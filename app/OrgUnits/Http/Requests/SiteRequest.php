<?php

namespace App\OrgUnits\Http\Requests;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

class SiteRequest extends OrgUnitRequest
{
    protected function uniqueSlug(): Unique
    {
        return Rule::unique('ORG_sites', 'slug')->ignore($this->route('site'));
    }
}
