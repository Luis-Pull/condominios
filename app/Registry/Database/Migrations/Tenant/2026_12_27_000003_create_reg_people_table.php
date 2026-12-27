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
        Schema::create('REG_people', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 63)->default(tenant('id'));
            // No foreign key: the users are not in the database of the tenant.
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('name');
            $table->string('document_number')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'id'], 'REG_people_key_unique');
            $table->unique(['tenant_id', 'user_id'], 'REG_people_user_id_unique');
        });

        // Blueprint does not declare a partial index.
        DB::statement('CREATE UNIQUE INDEX "REG_people_document_number_unique" ON "REG_people" ("tenant_id", "document_number") WHERE "document_number" IS NOT NULL');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('REG_people');
    }
};
