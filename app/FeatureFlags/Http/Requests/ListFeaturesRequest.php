<?php

namespace App\FeatureFlags\Http\Requests;

use App\FeatureFlags\FeatureScope;
use App\OrgUnits\Models\Site;
use App\Tenancy\Models\Tenant;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The features of the most specific level that the query names: the department, the site or the tenant.
 */
class ListFeaturesRequest extends FormRequest
{
    /**
     * Neither is `nullable`: an empty one would list the level above without saying so.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'site'       => ['required_with:department', 'integer'],
            'department' => ['integer'],
        ];
    }

    /**
     * @throws ModelNotFoundException When the tenant has no such site, or the site no such department.
     */
    public function scope(Tenant $tenant): FeatureScope
    {
        if (! $this->has('site')) {
            return new FeatureScope($tenant->id);
        }

        $site = Site::query()->findOrFail($this->integer('site'));

        if (! $this->has('department')) {
            return new FeatureScope($tenant->id, $site->id);
        }

        return new FeatureScope($tenant->id, $site->id, $site->departments()->findOrFail($this->integer('department'))->id);
    }
}
