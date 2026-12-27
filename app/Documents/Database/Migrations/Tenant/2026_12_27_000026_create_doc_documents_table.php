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
        Schema::create('DOC_documents', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 63)->default(tenant('id'));
            $table->unsignedBigInteger('site_id');
            // The record it is attached to, of any module. No foreign key: it can be of several tables.
            $table->string('documentable_type')->nullable();
            $table->unsignedBigInteger('documentable_id')->nullable();
            // The unit it is private to.
            $table->unsignedBigInteger('unit_id')->nullable();
            $table->string('category');
            $table->string('title');
            $table->string('disk');
            $table->string('path');
            $table->string('mime_type');
            $table->unsignedBigInteger('size');
            $table->char('checksum', 64);
            $table->string('visibility');
            // No foreign key: the users are not in the database of the tenant.
            $table->unsignedBigInteger('uploaded_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'site_id', 'id'], 'DOC_documents_key_unique');

            $table->foreign(['tenant_id', 'site_id'], 'DOC_documents_site_id_foreign')
                ->references(['tenant_id', 'id'])
                ->on('ORG_sites')
                ->restrictOnDelete();

            $table->foreign(['tenant_id', 'site_id', 'unit_id'], 'DOC_documents_unit_id_foreign')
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
        Schema::dropIfExists('DOC_documents');
    }
};
