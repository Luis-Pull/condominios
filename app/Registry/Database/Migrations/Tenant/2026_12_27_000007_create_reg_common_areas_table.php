<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('REG_common_areas', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 63)->default(tenant('id'));
            $table->unsignedBigInteger('site_id');
            // The building it belongs to. Null: it is of the whole condominium, like a park.
            $table->unsignedBigInteger('building_id')->nullable();
            $table->string('name');
            $table->string('status');
            $table->timestamps();

            $table->unique(['tenant_id', 'site_id', 'id'], 'REG_common_areas_key_unique');

            // A null building counts as a value here. Only PostgreSQL applies it: SQLite has no NULLS NOT DISTINCT,
            // so there it accepts a repeated name among the areas of the whole condominium.
            $table->unique(['tenant_id', 'site_id', 'building_id', 'name'], 'REG_common_areas_site_id_building_id_name_unique')
                ->nullsNotDistinct();

            $table->foreign(['tenant_id', 'site_id'], 'REG_common_areas_site_id_foreign')
                ->references(['tenant_id', 'id'])
                ->on('ORG_sites')
                ->restrictOnDelete();

            $table->foreign(['tenant_id', 'site_id', 'building_id'], 'REG_common_areas_building_id_foreign')
                ->references(['tenant_id', 'site_id', 'id'])
                ->on('REG_buildings')
                ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('REG_common_areas');
    }
};
