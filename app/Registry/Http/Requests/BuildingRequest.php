<?php

namespace App\Registry\Http\Requests;

use App\OrgUnits\Models\Site;
use App\Registry\Models\Building;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;
use Illuminate\Validation\ValidationException;

/**
 * Creates or updates a building. An update changes only the fields that it brings.
 */
class BuildingRequest extends FormRequest
{
    /**
     * @return array<string, list<string|Unique>>
     */
    public function rules(): array
    {
        /** @var Site $site */
        $site = $this->route('site');

        $uniqueName = Rule::unique('REG_buildings', 'name')
            ->where('site_id', $site->id)
            ->ignore($this->route('building'));

        return [
            'name'   => [...($this->isMethod('POST') ? [] : ['sometimes']), 'required', 'string', 'max:255', $uniqueName],
            'status' => ['sometimes', 'required', 'in:' . implode(',', Building::STATUSES)],
        ];
    }

    /**
     * Another request can take the name after the validation: the answer is the same.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $write
     * @return TResult
     */
    public function write(Closure $write): mixed
    {
        try {
            return $write();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['name' => __('validation.unique', ['attribute' => 'name'])]);
        }
    }
}
