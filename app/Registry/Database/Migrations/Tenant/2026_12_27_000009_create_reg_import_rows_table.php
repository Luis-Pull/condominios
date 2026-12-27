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
        Schema::create('REG_import_rows', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 63)->default(tenant('id'));
            $table->unsignedBigInteger('site_id');
            $table->unsignedBigInteger('import_batch_id');
            $table->integer('row_number');
            $table->json('payload');
            $table->string('status');
            $table->string('error')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'site_id', 'import_batch_id', 'row_number'], 'REG_import_rows_key_unique');
            $table->unique(['tenant_id', 'site_id', 'id'], 'REG_import_rows_scope_unique');

            $table->foreign(['tenant_id', 'site_id'], 'REG_import_rows_site_id_foreign')
                ->references(['tenant_id', 'id'])
                ->on('ORG_sites')
                ->restrictOnDelete();

            $table->foreign(['tenant_id', 'site_id', 'import_batch_id'], 'REG_import_rows_import_batch_id_foreign')
                ->references(['tenant_id', 'site_id', 'id'])
                ->on('REG_import_batches')
                ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('REG_import_rows');
    }
};
