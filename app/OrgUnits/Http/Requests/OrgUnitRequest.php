<?php

namespace App\OrgUnits\Http\Requests;

use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Unique;
use Illuminate\Validation\ValidationException;

/**
 * Creates or updates a site or a department: both are a name and a slug. An update changes only the
 * fields that it brings.
 */
abstract class OrgUnitRequest extends FormRequest
{
    /**
     * No other unit of the same parent has the slug.
     */
    abstract protected function uniqueSlug(): Unique;

    /**
     * @return array<string, list<string|Unique>>
     */
    public function rules(): array
    {
        $presence = $this->isMethod('POST') ? ['required'] : ['sometimes', 'required'];

        return [
            'name' => [...$presence, 'string', 'max:255'],
            'slug' => [...$presence, 'string', 'max:255', 'regex:/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $this->uniqueSlug()],
        ];
    }

    /**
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
            throw ValidationException::withMessages(['slug' => __('validation.unique', ['attribute' => 'slug'])]);
        }
    }

    /**
     * A new unit without a slug takes it from its name. An update never changes it on its own.
     */
    protected function prepareForValidation(): void
    {
        $name = $this->input('name');

        if ($this->isMethod('POST') && ! $this->filled('slug') && is_string($name)) {
            $this->merge(['slug' => Str::slug($name)]);
        }
    }
}
