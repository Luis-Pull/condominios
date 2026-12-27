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
        Schema::create('REG_buildings', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 63)->default(tenant('id'));
            $table->unsignedBigInteger('site_id');
            $table->string('name');
            $table->string('status');
            $table->timestamps();

            $table->unique(['tenant_id', 'site_id', 'id'], 'REG_buildings_key_unique');
            $table->unique(['tenant_id', 'site_id', 'name'], 'REG_buildings_site_id_name_unique');

            $table->foreign(['tenant_id', 'site_id'], 'REG_buildings_site_id_foreign')
                ->references(['tenant_id', 'id'])
                ->on('ORG_sites')
                ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('REG_buildings');
    }
};
