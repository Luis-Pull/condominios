<?php

namespace App\Billing\Http\Requests;

use App\Billing\Models\Supplier;
use App\OrgUnits\Http\Requests\ListRequest;
use Illuminate\Database\Eloquent\Builder;

/**
 * A page of suppliers, all or the ones that match its filters. An empty filter is the same as none.
 */
class SupplierListRequest extends ListRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            // Not the rule `boolean`: it rejects the words, which are what a client writes in a URL.
            'is_active' => ['nullable', 'in:true,false,1,0'],
            // PostgreSQL rejects, with an error, a text with a null byte or that is not UTF-8.
            'q' => ['nullable', 'string', 'max:255', 'regex:/\A[^\x00]*\z/u'],
        ];
    }

    /**
     * @param  Builder<Supplier>  $suppliers
     * @return Builder<Supplier>
     */
    public function filter(Builder $suppliers): Builder
    {
        if ($this->filled('is_active')) {
            $suppliers->where('is_active', $this->boolean('is_active'));
        }

        if ($this->filled('q')) {
            // The characters that LIKE gives a meaning to are searched as they are.
            $text = '%' . strtr($this->string('q')->toString(), ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';

            $suppliers->where(fn (Builder $match) => $match
                ->whereRaw('LOWER("name") LIKE LOWER(?) ESCAPE \'!\'', [$text])
                ->orWhereRaw('LOWER("tax_id") LIKE LOWER(?) ESCAPE \'!\'', [$text]));
        }

        return $suppliers;
    }
}
