<?php

namespace App\Registry\Database\Factories;

use App\Auth\Models\User;
use App\OrgUnits\Models\Site;
use App\Registry\Models\ImportBatch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ImportBatch>
 */
class ImportBatchFactory extends Factory
{
    protected $model = ImportBatch::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'site_id'       => Site::factory(),
            'type'          => ImportBatch::TYPE_REGISTRY,
            'file_name'     => 'registry.xlsx',
            'file_hash'     => fake()->sha256(),
            'status'        => ImportBatch::STATUS_UPLOADED,
            'rows_total'    => 0,
            'rows_rejected' => 0,
            'imported_by'   => User::factory(),
        ];
    }
}
