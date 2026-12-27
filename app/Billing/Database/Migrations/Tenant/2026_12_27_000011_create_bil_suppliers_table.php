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
        Schema::create('BIL_suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 63)->default(tenant('id'));
            $table->string('name');
            $table->string('tax_id')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->boolean('is_active');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'id'], 'BIL_suppliers_key_unique');
        });

        // Blueprint does not declare a partial index.
        DB::statement('CREATE UNIQUE INDEX "BIL_suppliers_tax_id_unique" ON "BIL_suppliers" ("tenant_id", "tax_id") WHERE "tax_id" IS NOT NULL');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('BIL_suppliers');
    }
};
