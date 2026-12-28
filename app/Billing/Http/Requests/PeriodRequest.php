<?php

namespace App\Billing\Http\Requests;

use App\Billing\Models\Period;
use App\OrgUnits\Models\Site;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;
use Symfony\Component\HttpFoundation\Response;

/**
 * Opens a period or changes its due date, the only field that changes after it is opened.
 */
class PeriodRequest extends FormRequest
{
    public const int MIN_YEAR = 2000;

    public const int MAX_YEAR = 2100;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        $month = [
            'year'  => ['required', 'integer', 'between:' . self::MIN_YEAR . ',' . self::MAX_YEAR],
            'month' => ['required', 'integer', 'between:1,12'],
        ];

        return [
            ...($this->isMethod('POST') ? $month : []),
            'due_on' => ['required', 'date_format:Y-m-d'],
        ];
    }

    /**
     * @return list<Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['year', 'month', 'due_on'])) {
                    return;
                }

                $startsOn = $this->startsOn()->toDateString();

                // Both are dates in the format Y-m-d, which sort as text.
                if ($this->string('due_on')->toString() < $startsOn) {
                    $validator->errors()->add('due_on', __('validation.after_or_equal', ['attribute' => 'due on', 'date' => $startsOn]));
                }
            },
        ];
    }

    /**
     * Open the month of the request.
     *
     * The database does not know that the months of a condominium are consecutive. With the lock of the condominium,
     * its periods change one at a time, so two requests at once do not repeat a month or leave a gap.
     */
    public function open(Site $site): Period
    {
        return DB::transaction(function () use ($site): Period {
            Site::query()->lockForUpdate()->findOrFail($site->id);
            $startsOn = $this->startsOn();
            $this->checkMonth($site, $startsOn);

            $period = new Period([
                'year'      => $startsOn->year,
                'month'     => $startsOn->month,
                'starts_on' => $startsOn,
                'ends_on'   => $startsOn->copy()->endOfMonth()->startOfDay(),
                'due_on'    => $this->validated('due_on'),
                'status'    => Period::STATUS_OPEN,
            ]);
            $period->site()->associate($site);
            $period->save();

            return $period;
        });
    }

    /**
     * Change the due date of a period that is still open.
     */
    public function change(Period $period): Period
    {
        return DB::transaction(function () use ($period): Period {
            Site::query()->lockForUpdate()->findOrFail($period->site_id);
            $current = Period::query()->findOrFail($period->id);

            abort_unless(
                $current->status === Period::STATUS_OPEN,
                Response::HTTP_CONFLICT,
                'The period is not open and cannot be changed.',
            );

            $current->update($this->safe(['due_on']));

            return $current;
        });
    }

    /**
     * The first day of the period: of the one in the path or, to open one, of the month of the request.
     */
    private function startsOn(): Carbon
    {
        /** @var Period|null $period */
        $period = $this->route('period');

        return $period->starts_on
            ?? Carbon::parse(sprintf('%04d-%02d-01', $this->integer('year'), $this->integer('month')));
    }

    /**
     * The first period of a condominium is any month, and each next one is the month after the last.
     */
    private function checkMonth(Site $site, Carbon $startsOn): void
    {
        $periods = Period::query()->whereBelongsTo($site);

        if ($periods->clone()->where('year', $startsOn->year)->where('month', $startsOn->month)->exists()) {
            throw ValidationException::withMessages(['month' => 'The condominium already has a period for this month.']);
        }

        $last = $periods->orderByDesc('year')->orderByDesc('month')->first();
        $next = $last?->starts_on->copy()->addMonth();

        if ($next !== null && ! $next->isSameDay($startsOn)) {
            throw ValidationException::withMessages(['month' => "The next period of the condominium is {$next->format('Y-m')}."]);
        }
    }
}
