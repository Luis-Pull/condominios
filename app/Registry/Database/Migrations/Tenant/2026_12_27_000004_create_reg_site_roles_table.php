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
        Schema::create('REG_site_roles', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 63)->default(tenant('id'));
            $table->unsignedBigInteger('site_id');
            // No foreign key: the users are not in the database of the tenant.
            $table->unsignedBigInteger('user_id');
            // The internal area where the role is held. Null: the role is of the whole condominium.
            $table->unsignedBigInteger('department_id')->nullable();
            $table->string('role');
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'site_id', 'id'], 'REG_site_roles_key_unique');

            // A null department counts as a value here. Only PostgreSQL applies it: SQLite has no NULLS NOT DISTINCT,
            // so there it accepts the same role twice when it has no department.
            $table->unique(['tenant_id', 'site_id', 'user_id', 'role', 'department_id', 'starts_on'], 'REG_site_roles_site_user_role_department_starts_on_unique')
                ->nullsNotDistinct();

            $table->foreign(['tenant_id', 'site_id'], 'REG_site_roles_site_id_foreign')
                ->references(['tenant_id', 'id'])
                ->on('ORG_sites')
                ->restrictOnDelete();

            $table->foreign(['tenant_id', 'site_id', 'department_id'], 'REG_site_roles_department_id_foreign')
                ->references(['tenant_id', 'site_id', 'id'])
                ->on('ORG_departments')
                ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('REG_site_roles');
    }
};
