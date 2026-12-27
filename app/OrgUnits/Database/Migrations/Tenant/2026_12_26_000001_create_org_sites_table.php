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
        Schema::create('ORG_sites', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 63)->default(tenant('id'));
            $table->string('name');
            $table->string('slug');
            $table->timestamps();

            // The tables of a site reference this key, so a row cannot name a site of another tenant.
            $table->unique(['tenant_id', 'id'], 'ORG_sites_key_unique');
            $table->unique(['tenant_id', 'slug'], 'ORG_sites_slug_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ORG_sites');
    }
};
