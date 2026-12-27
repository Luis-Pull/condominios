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
        Schema::create('REG_import_batches', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 63)->default(tenant('id'));
            $table->unsignedBigInteger('site_id');
            $table->string('type');
            $table->string('file_name');
            $table->char('file_hash', 64);
            $table->string('status');
            $table->integer('rows_total');
            $table->integer('rows_rejected');
            // No foreign key: the users are not in the database of the tenant.
            $table->unsignedBigInteger('imported_by');
            $table->timestamps();

            $table->unique(['tenant_id', 'site_id', 'id'], 'REG_import_batches_key_unique');

            $table->foreign(['tenant_id', 'site_id'], 'REG_import_batches_site_id_foreign')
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
        Schema::dropIfExists('REG_import_batches');
    }
};
