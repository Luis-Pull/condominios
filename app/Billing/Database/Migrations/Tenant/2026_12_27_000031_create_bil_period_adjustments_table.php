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
        Schema::create('BIL_period_adjustments', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 63)->default(tenant('id'));
            $table->unsignedBigInteger('site_id');
            // The closed period that is corrected.
            $table->unsignedBigInteger('period_id');
            $table->smallInteger('adjustment_no');
            // The open period that receives the adjustment.
            $table->unsignedBigInteger('applied_period_id');
            $table->unsignedBigInteger('expense_id')->nullable();
            $table->unsignedBigInteger('statement_line_id')->nullable();
            $table->text('reason');
            $table->decimal('amount', 14, 2);
            // No foreign key: the users are not in the database of the tenant.
            $table->unsignedBigInteger('created_by');
            $table->timestamps();

            $table->unique(['tenant_id', 'site_id', 'period_id', 'adjustment_no'], 'BIL_period_adjustments_key_unique');
            $table->unique(['tenant_id', 'site_id', 'id'], 'BIL_period_adjustments_scope_unique');

            $table->foreign(['tenant_id', 'site_id'], 'BIL_period_adjustments_site_id_foreign')
                ->references(['tenant_id', 'id'])
                ->on('ORG_sites')
                ->restrictOnDelete();

            $table->foreign(['tenant_id', 'site_id', 'period_id'], 'BIL_period_adjustments_period_id_foreign')
                ->references(['tenant_id', 'site_id', 'id'])
                ->on('BIL_periods')
                ->restrictOnDelete();

            $table->foreign(['tenant_id', 'site_id', 'applied_period_id'], 'BIL_period_adjustments_applied_period_id_foreign')
                ->references(['tenant_id', 'site_id', 'id'])
                ->on('BIL_periods')
                ->restrictOnDelete();

            $table->foreign(['tenant_id', 'site_id', 'expense_id'], 'BIL_period_adjustments_expense_id_foreign')
                ->references(['tenant_id', 'site_id', 'id'])
                ->on('BIL_expenses')
                ->restrictOnDelete();

            $table->foreign(['tenant_id', 'site_id', 'statement_line_id'], 'BIL_period_adjustments_statement_line_id_foreign')
                ->references(['tenant_id', 'site_id', 'id'])
                ->on('BIL_statement_lines')
                ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('BIL_period_adjustments');
    }
};
