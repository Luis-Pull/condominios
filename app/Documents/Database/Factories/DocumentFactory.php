<?php

namespace App\Documents\Database\Factories;

use App\Documents\Models\Document;
use App\OrgUnits\Models\Site;
use App\Registry\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Document>
 */
class DocumentFactory extends Factory
{
    protected $model = Document::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'unit_id' => null,
            // The site of the unit, when it has one.
            'site_id' => fn (array $attributes) => $attributes['unit_id'] === null
                ? Site::factory()
                : Unit::query()->whereKey($attributes['unit_id'])->value('site_id'),
            'category'   => Document::CATEGORY_INVOICE,
            'title'      => 'Invoice',
            'disk'       => 'local',
            'path'       => fake()->unique()->numerify('documents/########.pdf'),
            'mime_type'  => 'application/pdf',
            'size'       => 1024,
            'checksum'   => fake()->sha256(),
            'visibility' => Document::VISIBILITY_INTERNAL,
        ];
    }
}
