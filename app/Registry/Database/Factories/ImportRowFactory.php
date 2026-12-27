<?php

namespace App\Registry\Database\Factories;

use App\Registry\Models\ImportBatch;
use App\Registry\Models\ImportRow;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ImportRow>
 */
class ImportRowFactory extends Factory
{
    protected $model = ImportRow::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'import_batch_id' => ImportBatch::factory(),
            'site_id'         => fn (array $attributes) => ImportBatch::query()->whereKey($attributes['import_batch_id'])->value('site_id'),
            'row_number'      => fake()->unique()->numberBetween(1, 100000),
            'payload'         => ['unit' => 'A-101', 'owner' => 'Ana Paz'],
            'status'          => ImportRow::STATUS_VALID,
        ];
    }
}
