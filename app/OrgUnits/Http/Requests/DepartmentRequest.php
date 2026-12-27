<?php

namespace App\OrgUnits\Http\Requests;

use App\OrgUnits\Models\Site;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

class DepartmentRequest extends OrgUnitRequest
{
    protected function uniqueSlug(): Unique
    {
        /** @var Site $site */
        $site = $this->route('site');

        return Rule::unique('ORG_departments', 'slug')
            ->where('site_id', $site->id)
            ->ignore($this->route('department'));
    }
}
