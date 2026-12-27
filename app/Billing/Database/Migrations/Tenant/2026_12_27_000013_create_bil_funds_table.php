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
        Schema::create('BIL_funds', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 63)->default(tenant('id'));
            $table->unsignedBigInteger('site_id');
            $table->string('name');
            $table->string('type');
            // What the units pay to the fund each month, shared among them.
            $table->decimal('monthly_contribution', 14, 2)->nullable();
            $table->string('accounting_code')->nullable();
            $table->boolean('is_active');
            $table->timestamps();

            $table->unique(['tenant_id', 'site_id', 'id'], 'BIL_funds_key_unique');
            $table->unique(['tenant_id', 'site_id', 'name'], 'BIL_funds_site_id_name_unique');

            $table->foreign(['tenant_id', 'site_id'], 'BIL_funds_site_id_foreign')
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
        Schema::dropIfExists('BIL_funds');
    }
};
