<?php

namespace App\Billing\Http\Requests;

use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;
use Illuminate\Validation\ValidationException;

/**
 * Creates or updates a supplier. An update changes only the fields that it brings.
 */
class SupplierRequest extends FormRequest
{
    /**
     * @return array<string, list<string|Unique>>
     */
    public function rules(): array
    {
        $presence = $this->isMethod('POST') ? ['required'] : ['sometimes', 'required'];
        // PostgreSQL rejects, with an error, a text with a null byte.
        $text = ['string', 'max:255', 'regex:/\A[^\x00]*\z/u'];

        return [
            'name' => [...$presence, ...$text],
            // A deleted supplier keeps its tax id, so the rule also looks at the deleted ones.
            'tax_id'    => ['nullable', ...$text, Rule::unique('BIL_suppliers', 'tax_id')->ignore($this->route('supplier'))],
            'email'     => ['nullable', ...$text, 'email'],
            'phone'     => ['nullable', ...$text],
            'is_active' => ['sometimes', 'required', 'boolean'],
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
            throw ValidationException::withMessages(['tax_id' => __('validation.unique', ['attribute' => 'tax id'])]);
        }
    }
}
