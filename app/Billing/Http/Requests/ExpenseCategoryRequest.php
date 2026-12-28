<?php

namespace App\Billing\Http\Requests;

use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;
use Illuminate\Validation\ValidationException;

/**
 * Creates or updates an expense category. An update changes only the fields that it brings.
 */
class ExpenseCategoryRequest extends FormRequest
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
            'name'            => [...$presence, ...$text, Rule::unique('BIL_expense_categories', 'name')->ignore($this->route('expense_category'))],
            'accounting_code' => ['nullable', ...$text],
            'is_active'       => ['sometimes', 'required', 'boolean'],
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
