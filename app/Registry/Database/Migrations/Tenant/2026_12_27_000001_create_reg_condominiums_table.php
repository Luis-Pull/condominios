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
        Schema::create('REG_condominiums', function (Blueprint $table) {
            $table->string('tenant_id', 63)->default(tenant('id'));
            // The site identifies its condominium: there is one row at most for each site.
            $table->unsignedBigInteger('site_id');
            $table->string('address')->nullable();
            $table->char('currency', 3);
            $table->string('timezone');
            $table->string('status');
            $table->timestamps();

            $table->primary('site_id', 'REG_condominiums_pkey');
            $table->unique(['tenant_id', 'site_id'], 'REG_condominiums_key_unique');

            $table->foreign(['tenant_id', 'site_id'], 'REG_condominiums_site_id_foreign')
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
        Schema::dropIfExists('REG_condominiums');
    }
};
