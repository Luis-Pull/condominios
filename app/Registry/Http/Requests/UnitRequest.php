<?php

namespace App\Registry\Http\Requests;

use App\OrgUnits\Models\Site;
use App\Registry\Models\Building;
use App\Registry\Models\Unit;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\Unique;

/**
 * Creates or updates a unit. An update changes only the fields that it brings. Only a parking space or a storage room
 * has a main unit, with the type and the main unit that the unit would have after the request.
 */
class UnitRequest extends FormRequest
{
    /**
     * @return array<string, list<string|Unique|Exists|Closure>>
     */
    public function rules(): array
    {
        /** @var Site $site */
        $site = $this->route('site');
        /** @var Unit|null $unit */
        $unit = $this->route('unit');

        $presence = $this->isMethod('POST') ? ['required'] : ['sometimes', 'required'];

        // The code of a deleted unit is still taken, as in the index of the table.
        $uniqueCode = Rule::unique('REG_units', 'code')->where('site_id', $site->id)->ignore($unit);

        // An accessory unit is not the main one of another.
        $mainUnit = Rule::exists('REG_units', 'id')->where('site_id', $site->id)->withoutTrashed()->whereNull('parent_unit_id');

        if ($unit !== null) {
            $mainUnit->whereNot('id', $unit->id);
        }

        return [
            'code' => [...$presence, 'string', 'max:255', $uniqueCode],
            'type' => [...$presence, 'in:' . implode(',', Unit::TYPES), function (string $attribute, mixed $value, Closure $fail) use ($unit): void {
                if ($unit?->parent_unit_id !== null && ! $this->has('parent_unit_id') && ! in_array($value, Unit::ACCESSORY_TYPES, true)) {
                    $fail('A unit that has a main unit must be a parking space or a storage room.');
                }
            }],
            'floor'          => ['sometimes', 'nullable', 'string', 'max:255'],
            'status'         => ['sometimes', 'required', 'in:' . implode(',', Unit::STATUSES)],
            'building_id'    => ['sometimes', 'nullable', 'integer', Rule::exists('REG_buildings', 'id')->where('site_id', $site->id)],
            'parent_unit_id' => ['sometimes', 'nullable', 'integer', $mainUnit, function (string $attribute, mixed $value, Closure $fail) use ($unit): void {
                if (! in_array($this->input('type', $unit?->type), Unit::ACCESSORY_TYPES, true)) {
                    $fail('Only a parking space or a storage room can have a main unit.');
                }

                if ($unit?->accessoryUnits()->exists()) {
                    $fail('A unit that is the main one of others cannot have a main unit.');
                }
            }],
        ];
    }

    /**
     * Save the unit with the fields of the request. The database does not check the rules of the main unit, so the unit
     * is read and they run again once no other request can write a unit of the condominium, or delete the building.
     */
    public function write(Unit $unit, Site $site): void
    {
        $unit->getConnection()->transaction(function () use ($unit, $site): void {
            Site::query()->lockForUpdate()->findOrFail($site->id);

            if ($unit->exists) {
                Unit::query()->findOrFail($unit->id);
                $unit->refresh();
            }

            Building::query()->whereKey($this->validated('building_id'))->sharedLock()->first();
            $this->getValidatorInstance()->validate();

            $unit->fill($this->validated())->save();
        });
    }
}
