<?php

namespace App\Billing\Http\Requests;

use App\Billing\Models\Period;
use App\Support\Api\ListRequest;
use Illuminate\Database\Eloquent\Builder;

/**
 * A page of periods, all or the ones that match its filters. An empty filter is the same as none.
 */
class PeriodListRequest extends ListRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            // PostgreSQL rejects, with an error, a year that does not fit in the column.
            'year'   => ['nullable', 'integer', 'between:' . PeriodRequest::MIN_YEAR . ',' . PeriodRequest::MAX_YEAR],
            'status' => ['nullable', 'in:' . implode(',', Period::STATUSES)],
        ];
    }

    /**
     * @param  Builder<Period>  $periods
     * @return Builder<Period>
     */
    public function filter(Builder $periods): Builder
    {
        if ($this->filled('year')) {
            $periods->where('year', $this->integer('year'));
        }

        if ($this->filled('status')) {
            $periods->where('status', $this->string('status')->toString());
        }

        return $periods;
    }
}
