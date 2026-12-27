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
        Schema::create('BIL_expenses', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 63)->default(tenant('id'));
            $table->unsignedBigInteger('site_id');
            $table->unsignedBigInteger('period_id');
            $table->unsignedBigInteger('supplier_id')->nullable();
            $table->unsignedBigInteger('expense_category_id');
            $table->unsignedBigInteger('fund_id');
            $table->unsignedBigInteger('sector_id');
            $table->string('kind');
            $table->string('allocation_method');
            $table->string('description');
            $table->string('invoice_number')->nullable();
            $table->date('invoice_date')->nullable();
            // The amount of the invoice. Negative in a credit note.
            $table->decimal('amount', 14, 2);
            // The part that the units pay. The fund absorbs the rest.
            $table->decimal('distributable_amount', 14, 2);
            $table->decimal('fixed_amount_per_unit', 14, 2)->nullable();
            $table->string('status');
            // No foreign key: the users are not in the database of the tenant.
            $table->unsignedBigInteger('created_by');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'site_id', 'id'], 'BIL_expenses_key_unique');

            $table->foreign(['tenant_id', 'site_id'], 'BIL_expenses_site_id_foreign')
                ->references(['tenant_id', 'id'])
                ->on('ORG_sites')
                ->restrictOnDelete();

            $table->foreign(['tenant_id', 'site_id', 'period_id'], 'BIL_expenses_period_id_foreign')
                ->references(['tenant_id', 'site_id', 'id'])
                ->on('BIL_periods')
                ->restrictOnDelete();

            $table->foreign(['tenant_id', 'supplier_id'], 'BIL_expenses_supplier_id_foreign')
                ->references(['tenant_id', 'id'])
                ->on('BIL_suppliers')
                ->restrictOnDelete();

            $table->foreign(['tenant_id', 'expense_category_id'], 'BIL_expenses_expense_category_id_foreign')
                ->references(['tenant_id', 'id'])
                ->on('BIL_expense_categories')
                ->restrictOnDelete();

            $table->foreign(['tenant_id', 'site_id', 'fund_id'], 'BIL_expenses_fund_id_foreign')
                ->references(['tenant_id', 'site_id', 'id'])
                ->on('BIL_funds')
                ->restrictOnDelete();

            $table->foreign(['tenant_id', 'site_id', 'sector_id'], 'BIL_expenses_sector_id_foreign')
                ->references(['tenant_id', 'site_id', 'id'])
                ->on('BIL_sectors')
                ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('BIL_expenses');
    }
};
