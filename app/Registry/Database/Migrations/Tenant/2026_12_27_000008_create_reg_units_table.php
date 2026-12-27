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
        Schema::create('REG_units', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 63)->default(tenant('id'));
            $table->unsignedBigInteger('site_id');
            // Null: it is in no building, like a house.
            $table->unsignedBigInteger('building_id')->nullable();
            // The main unit of an accessory one, like the apartment of a parking space.
            $table->unsignedBigInteger('parent_unit_id')->nullable();
            $table->string('code');
            $table->string('type');
            $table->string('floor')->nullable();
            $table->string('status');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'site_id', 'id'], 'REG_units_key_unique');
            $table->unique(['tenant_id', 'site_id', 'code'], 'REG_units_site_id_code_unique');

            $table->foreign(['tenant_id', 'site_id'], 'REG_units_site_id_foreign')
                ->references(['tenant_id', 'id'])
                ->on('ORG_sites')
                ->restrictOnDelete();

            $table->foreign(['tenant_id', 'site_id', 'building_id'], 'REG_units_building_id_foreign')
                ->references(['tenant_id', 'site_id', 'id'])
                ->on('REG_buildings')
                ->restrictOnDelete();

            $table->foreign(['tenant_id', 'site_id', 'parent_unit_id'], 'REG_units_parent_unit_id_foreign')
                ->references(['tenant_id', 'site_id', 'id'])
                ->on('REG_units')
                ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('REG_units');
    }
};
