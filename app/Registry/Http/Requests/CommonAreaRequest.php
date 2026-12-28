<?php

namespace App\Registry\Http\Requests;

use App\OrgUnits\Models\Site;
use App\Registry\Models\CommonArea;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;
use Symfony\Component\HttpFoundation\Response;

/**
 * Creates or updates a common area. An update changes only the fields that it brings: a null building moves the
 * area to the whole condominium, and a request without a building leaves it where it is.
 */
class CommonAreaRequest extends FormRequest
{
    /**
     * @return array<string, list<string|Exists>>
     */
    public function rules(): array
    {
        return [
            'name'        => [...($this->isMethod('POST') ? [] : ['sometimes']), 'required', 'string', 'max:255'],
            'building_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('REG_buildings', 'id')->where('site_id', $this->site()->id),
            ],
            'status' => ['sometimes', 'required', 'in:' . implode(',', CommonArea::STATUSES)],
        ];
    }

    /**
     * The name is unique in the place where the area ends up, which either field can change. It is checked here, and
     * not only by the index, because SQLite accepts a repeated name among the areas of the whole condominium.
     *
     * @return list<Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['name', 'building_id'])) {
                    return;
                }

                /** @var CommonArea|null $commonArea */
                $commonArea = $this->route('common_area');

                $isTaken = CommonArea::query()
                    ->whereBelongsTo($this->site())
                    ->where('building_id', $this->input('building_id', $commonArea?->building_id))
                    ->where('name', $this->input('name', $commonArea?->name))
                    ->whereKeyNot($commonArea?->id)
                    ->exists();

                if ($isTaken) {
                    $validator->errors()->add('name', __('validation.unique', ['attribute' => 'name']));
                }
            },
        ];
    }

    /**
     * Another request can take the name, or delete the building or the condominium, after the validation: the answer
     * is the same as if it had done it before.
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
        } catch (QueryException $exception) {
            if (! in_array($exception->getCode(), ['23000', '23503'], true)) {
                throw $exception;
            }

            abort_unless(Site::query()->whereKey($this->site()->id)->exists(), Response::HTTP_NOT_FOUND);

            throw ValidationException::withMessages(['building_id' => __('validation.exists', ['attribute' => 'building id'])]);
        }
    }

    private function site(): Site
    {
        /** @var Site $site */
        $site = $this->route('site');

        return $site;
    }
}
