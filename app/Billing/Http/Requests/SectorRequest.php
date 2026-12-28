<?php

namespace App\Billing\Http\Requests;

use App\Billing\Models\Sector;
use App\OrgUnits\Models\Site;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\Unique;
use Illuminate\Validation\ValidationException;

/**
 * Creates or updates a sector. An update changes only the fields that it brings: a null building takes the sector
 * out of its building, and a request without a building leaves it where it is.
 */
class SectorRequest extends FormRequest
{
    /**
     * @return array<string, list<string|Exists|Unique>>
     */
    public function rules(): array
    {
        /** @var Site $site */
        $site = $this->route('site');

        $presence = $this->isMethod('POST') ? ['required'] : ['sometimes', 'required'];
        $uniqueName = Rule::unique('BIL_sectors', 'name')
            ->where('site_id', $site->id)
            ->ignore($this->route('sector'));

        return [
            // PostgreSQL rejects, with an error, a text with a null byte.
            'name'        => [...$presence, 'string', 'max:255', 'regex:/\A[^\x00]*\z/u', $uniqueName],
            'is_general'  => [...$presence, 'boolean'],
            'building_id' => ['nullable', 'integer', Rule::exists('REG_buildings', 'id')->where('site_id', $site->id)],
        ];
    }

    /**
     * Write the fields of the request in a new sector or in one that exists.
     *
     * The database does not know that a condominium has one general sector. With the lock of the condominium, its
     * sectors change one at a time, so two requests at once do not leave two.
     *
     * Another request can take the name, or delete the building, after the validation: the answer is the same as if
     * it had done it before.
     */
    public function write(Sector $sector): Sector
    {
        try {
            return DB::transaction(function () use ($sector): Sector {
                Site::query()->lockForUpdate()->findOrFail($sector->site_id);

                $current = $sector->exists ? Sector::query()->findOrFail($sector->id) : $sector;
                $current->fill($this->validated());
                $this->checkGeneralSector($current);
                $current->save();

                return $current;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['name' => __('validation.unique', ['attribute' => 'name'])]);
        } catch (QueryException $exception) {
            if (! in_array($exception->getCode(), ['23000', '23503'], true)) {
                throw $exception;
            }

            throw ValidationException::withMessages(['building_id' => __('validation.exists', ['attribute' => 'building id'])]);
        }
    }

    /**
     * A condominium has one general sector, which stays as such and has no building. It is checked here, and not
     * only by the database, because SQLite accepts a general sector of a building.
     */
    private function checkGeneralSector(Sector $sector): void
    {
        $wasGeneral = $sector->exists && $sector->getOriginal('is_general');

        if (! $sector->is_general) {
            if ($wasGeneral) {
                throw ValidationException::withMessages(['is_general' => 'The general sector cannot stop being the general one.']);
            }

            return;
        }

        $hasAnother = ! $wasGeneral && Sector::query()
            ->where('site_id', $sector->site_id)
            ->where('is_general', true)
            ->exists();

        if ($hasAnother) {
            throw ValidationException::withMessages(['is_general' => 'The condominium already has a general sector.']);
        }

        if ($sector->building_id !== null) {
            throw ValidationException::withMessages(['building_id' => 'The general sector cannot have a building.']);
        }
    }
}
