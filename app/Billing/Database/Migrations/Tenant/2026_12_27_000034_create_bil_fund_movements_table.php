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
        Schema::create('BIL_fund_movements', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 63)->default(tenant('id'));
            $table->unsignedBigInteger('site_id');
            $table->unsignedBigInteger('fund_id');
            $table->integer('movement_no');
            $table->unsignedBigInteger('period_id');
            $table->string('type');
            // Positive: it enters the fund. Negative: it leaves it.
            $table->decimal('amount', 14, 2);
            $table->date('occurred_on');
            $table->unsignedBigInteger('payment_allocation_id')->nullable();
            $table->unsignedBigInteger('expense_payment_id')->nullable();
            // The other side of a transfer between two funds.
            $table->unsignedBigInteger('related_movement_id')->nullable();
            $table->string('description')->nullable();
            // No foreign key: the users are not in the database of the tenant.
            $table->unsignedBigInteger('created_by');
            $table->timestamps();

            $table->unique(['tenant_id', 'site_id', 'fund_id', 'movement_no'], 'BIL_fund_movements_key_unique');
            $table->unique(['tenant_id', 'site_id', 'id'], 'BIL_fund_movements_scope_unique');

            $table->foreign(['tenant_id', 'site_id'], 'BIL_fund_movements_site_id_foreign')
                ->references(['tenant_id', 'id'])
                ->on('ORG_sites')
                ->restrictOnDelete();

            $table->foreign(['tenant_id', 'site_id', 'fund_id'], 'BIL_fund_movements_fund_id_foreign')
                ->references(['tenant_id', 'site_id', 'id'])
                ->on('BIL_funds')
                ->restrictOnDelete();

            $table->foreign(['tenant_id', 'site_id', 'period_id'], 'BIL_fund_movements_period_id_foreign')
                ->references(['tenant_id', 'site_id', 'id'])
                ->on('BIL_periods')
                ->restrictOnDelete();

            $table->foreign(['tenant_id', 'site_id', 'payment_allocation_id'], 'BIL_fund_movements_payment_allocation_id_foreign')
                ->references(['tenant_id', 'site_id', 'id'])
                ->on('COL_payment_allocations')
                ->restrictOnDelete();

            $table->foreign(['tenant_id', 'site_id', 'expense_payment_id'], 'BIL_fund_movements_expense_payment_id_foreign')
                ->references(['tenant_id', 'site_id', 'id'])
                ->on('BIL_expense_payments')
                ->restrictOnDelete();

            $table->foreign(['tenant_id', 'site_id', 'related_movement_id'], 'BIL_fund_movements_related_movement_id_foreign')
                ->references(['tenant_id', 'site_id', 'id'])
                ->on('BIL_fund_movements')
                ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('BIL_fund_movements');
    }
};
