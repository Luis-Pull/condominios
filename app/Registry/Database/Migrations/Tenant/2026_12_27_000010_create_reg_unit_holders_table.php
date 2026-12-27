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
        Schema::create('REG_unit_holders', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 63)->default(tenant('id'));
            $table->unsignedBigInteger('site_id');
            $table->unsignedBigInteger('unit_id');
            $table->unsignedBigInteger('person_id');
            $table->string('role');
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->boolean('is_billing_contact');
            $table->timestamps();

            $table->unique(['tenant_id', 'site_id', 'unit_id', 'person_id', 'role', 'starts_on'], 'REG_unit_holders_key_unique');
            $table->unique(['tenant_id', 'site_id', 'id'], 'REG_unit_holders_scope_unique');

            $table->foreign(['tenant_id', 'site_id'], 'REG_unit_holders_site_id_foreign')
                ->references(['tenant_id', 'id'])
                ->on('ORG_sites')
                ->restrictOnDelete();

            $table->foreign(['tenant_id', 'site_id', 'unit_id'], 'REG_unit_holders_unit_id_foreign')
                ->references(['tenant_id', 'site_id', 'id'])
                ->on('REG_units')
                ->restrictOnDelete();

            // A person is of the tenant, not of a site.
            $table->foreign(['tenant_id', 'person_id'], 'REG_unit_holders_person_id_foreign')
                ->references(['tenant_id', 'id'])
                ->on('REG_people')
                ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('REG_unit_holders');
    }
};
