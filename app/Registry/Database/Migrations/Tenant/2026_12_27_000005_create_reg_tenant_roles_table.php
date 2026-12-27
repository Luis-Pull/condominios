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
        Schema::create('REG_tenant_roles', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 63)->default(tenant('id'));
            // No foreign key: the users are not in the database of the tenant.
            $table->unsignedBigInteger('user_id');
            $table->string('role');
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'user_id', 'role', 'starts_on'], 'REG_tenant_roles_key_unique');
            $table->unique(['tenant_id', 'id'], 'REG_tenant_roles_scope_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('REG_tenant_roles');
    }
};
