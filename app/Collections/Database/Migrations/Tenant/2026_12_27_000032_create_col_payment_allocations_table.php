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
        Schema::create('COL_payment_allocations', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 63)->default(tenant('id'));
            $table->unsignedBigInteger('site_id');
            $table->unsignedBigInteger('payment_id');
            $table->smallInteger('allocation_no');
            $table->unsignedBigInteger('unit_id');
            // Null: it is a balance in favor of the unit.
            $table->unsignedBigInteger('statement_id')->nullable();
            $table->decimal('amount', 14, 2);
            // No foreign key: the users are not in the database of the tenant.
            $table->unsignedBigInteger('allocated_by');
            $table->timestamp('allocated_at');
            $table->timestamp('reversed_at')->nullable();
            $table->unsignedBigInteger('reversed_by')->nullable();
            $table->string('reversal_reason')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'site_id', 'payment_id', 'allocation_no'], 'COL_payment_allocations_key_unique');
            $table->unique(['tenant_id', 'site_id', 'id'], 'COL_payment_allocations_scope_unique');

            $table->foreign(['tenant_id', 'site_id'], 'COL_payment_allocations_site_id_foreign')
                ->references(['tenant_id', 'id'])
                ->on('ORG_sites')
                ->restrictOnDelete();

            $table->foreign(['tenant_id', 'site_id', 'payment_id'], 'COL_payment_allocations_payment_id_foreign')
                ->references(['tenant_id', 'site_id', 'id'])
                ->on('COL_payments')
                ->restrictOnDelete();

            $table->foreign(['tenant_id', 'site_id', 'unit_id'], 'COL_payment_allocations_unit_id_foreign')
                ->references(['tenant_id', 'site_id', 'id'])
                ->on('REG_units')
                ->restrictOnDelete();

            $table->foreign(['tenant_id', 'site_id', 'statement_id'], 'COL_payment_allocations_statement_id_foreign')
                ->references(['tenant_id', 'site_id', 'id'])
                ->on('BIL_statements')
                ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('COL_payment_allocations');
    }
};
