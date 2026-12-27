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
        Schema::create('BIL_unit_coefficients', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 63)->default(tenant('id'));
            $table->unsignedBigInteger('site_id');
            $table->unsignedBigInteger('sector_id');
            $table->unsignedBigInteger('unit_id');
            // A percentage: 2.000000 is 2 %.
            $table->decimal('coefficient', 9, 6);
            $table->date('effective_from');
            // Null: it is in force.
            $table->date('effective_to')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'site_id', 'sector_id', 'unit_id', 'effective_from'], 'BIL_unit_coefficients_key_unique');
            $table->unique(['tenant_id', 'site_id', 'id'], 'BIL_unit_coefficients_scope_unique');

            $table->foreign(['tenant_id', 'site_id'], 'BIL_unit_coefficients_site_id_foreign')
                ->references(['tenant_id', 'id'])
                ->on('ORG_sites')
                ->restrictOnDelete();

            $table->foreign(['tenant_id', 'site_id', 'sector_id'], 'BIL_unit_coefficients_sector_id_foreign')
                ->references(['tenant_id', 'site_id', 'id'])
                ->on('BIL_sectors')
                ->restrictOnDelete();

            $table->foreign(['tenant_id', 'site_id', 'unit_id'], 'BIL_unit_coefficients_unit_id_foreign')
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
        Schema::dropIfExists('BIL_unit_coefficients');
    }
};
