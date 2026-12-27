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
        Schema::create('ORG_departments', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 63)->default(tenant('id'));
            $table->unsignedBigInteger('site_id');
            $table->string('name');
            $table->string('slug');
            $table->timestamps();

            // The tables of a site reference this key, so a row cannot name a department of another site.
            $table->unique(['tenant_id', 'site_id', 'id'], 'ORG_departments_key_unique');
            $table->unique(['tenant_id', 'site_id', 'slug'], 'ORG_departments_site_id_slug_unique');

            $table->foreign(['tenant_id', 'site_id'], 'ORG_departments_site_id_foreign')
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
        Schema::dropIfExists('ORG_departments');
    }
};
