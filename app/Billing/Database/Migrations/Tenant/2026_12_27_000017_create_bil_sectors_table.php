<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('BIL_sectors', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 63)->default(tenant('id'));
            $table->unsignedBigInteger('site_id');
            // Null: it is the general sector, or it crosses buildings, like the parking spaces.
            $table->unsignedBigInteger('building_id')->nullable();
            $table->string('name');
            $table->boolean('is_general');
            $table->timestamps();

            $table->unique(['tenant_id', 'site_id', 'id'], 'BIL_sectors_key_unique');
            $table->unique(['tenant_id', 'site_id', 'name'], 'BIL_sectors_site_id_name_unique');

            $table->foreign(['tenant_id', 'site_id'], 'BIL_sectors_site_id_foreign')
                ->references(['tenant_id', 'id'])
                ->on('ORG_sites')
                ->restrictOnDelete();

            $table->foreign(['tenant_id', 'site_id', 'building_id'], 'BIL_sectors_building_id_foreign')
                ->references(['tenant_id', 'site_id', 'id'])
                ->on('REG_buildings')
                ->restrictOnDelete();
        });

        // The general sector is of the whole condominium. Only PostgreSQL applies it: Blueprint does not declare a
        // check and SQLite cannot add one to a table, so there it accepts a general sector of a building.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE "BIL_sectors" ADD CONSTRAINT "BIL_sectors_general_check" CHECK (NOT ("is_general" AND "building_id" IS NOT NULL))');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('BIL_sectors');
    }
};
