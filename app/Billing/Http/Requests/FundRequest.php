<?php

namespace App\Billing\Http\Requests;

use App\Billing\Models\Fund;
use App\OrgUnits\Models\Site;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;
use Illuminate\Validation\ValidationException;

/**
 * Creates or updates a fund. An update changes only the fields that it brings.
 */
class FundRequest extends FormRequest
{
    /**
     * @return array<string, list<string|Unique>>
     */
    public function rules(): array
    {
        /** @var Site $site */
        $site = $this->route('site');

        $presence = $this->isMethod('POST') ? ['required'] : ['sometimes', 'required'];
        // PostgreSQL rejects, with an error, a text with a null byte.
        $text = ['string', 'max:255', 'regex:/\A[^\x00]*\z/u'];
        $uniqueName = Rule::unique('BIL_funds', 'name')
            ->where('site_id', $site->id)
            ->ignore($this->route('fund'));

        return [
            // Bail: the query of the unique name does not run with a text that PostgreSQL rejects.
            'name' => ['bail', ...$presence, ...$text, $uniqueName],
            'type' => [...$presence, 'string', 'in:' . implode(',', Fund::TYPES)],
            // The maximum is the one of the column.
            'monthly_contribution' => ['bail', 'nullable', 'numeric', 'decimal:0,2', 'between:0,999999999999.99'],
            'accounting_code'      => ['nullable', ...$text],
            'is_active'            => ['sometimes', 'required', 'boolean'],
        ];
    }

    /**
     * Write the fields of the request in a new fund or in one that exists.
     *
     * The database does not know that a condominium has one operating fund. With the lock of the condominium, its
     * funds change one at a time, so two requests at once do not leave two.
     */
    public function write(Fund $fund): Fund
    {
        try {
            return DB::transaction(function () use ($fund): Fund {
                Site::query()->lockForUpdate()->findOrFail($fund->site_id);

                $current = $fund->exists ? Fund::query()->findOrFail($fund->id) : $fund;
                $current->fill($this->validated());
                $this->checkOperatingFund($current);
                $current->save();

                return $current;
            });
        } catch (UniqueConstraintViolationException) {
            // Another request can take the name after the validation: the answer is the same.
            throw ValidationException::withMessages(['name' => __('validation.unique', ['attribute' => 'name'])]);
        }
    }

    /**
     * A condominium has one operating fund, which stays as such and active.
     */
    private function checkOperatingFund(Fund $fund): void
    {
        $wasOperating = $fund->exists && $fund->getOriginal('type') === Fund::TYPE_OPERATING;

        if ($fund->type !== Fund::TYPE_OPERATING) {
            if ($wasOperating) {
                throw ValidationException::withMessages(['type' => 'The type of the operating fund cannot be changed.']);
            }

            return;
        }

        $hasAnother = ! $wasOperating && Fund::query()
            ->where('site_id', $fund->site_id)
            ->where('type', Fund::TYPE_OPERATING)
            ->exists();

        if ($hasAnother) {
            throw ValidationException::withMessages(['type' => 'The condominium already has an operating fund.']);
        }

        if (! $fund->is_active) {
            throw ValidationException::withMessages(['is_active' => 'The operating fund cannot be inactive.']);
        }
    }
}
