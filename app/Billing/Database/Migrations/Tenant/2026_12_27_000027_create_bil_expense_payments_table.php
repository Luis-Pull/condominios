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
        Schema::create('BIL_expense_payments', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 63)->default(tenant('id'));
            $table->unsignedBigInteger('site_id');
            $table->unsignedBigInteger('expense_id');
            $table->smallInteger('payment_no');
            $table->unsignedBigInteger('fund_id');
            // Null: it is not reconciled with the bank.
            $table->unsignedBigInteger('bank_transaction_id')->nullable();
            $table->date('paid_on');
            $table->decimal('amount', 14, 2);
            $table->string('method');
            $table->string('reference')->nullable();
            // No foreign key: the users are not in the database of the tenant.
            $table->unsignedBigInteger('created_by');
            $table->timestamps();

            $table->unique(['tenant_id', 'site_id', 'expense_id', 'payment_no'], 'BIL_expense_payments_key_unique');
            $table->unique(['tenant_id', 'site_id', 'id'], 'BIL_expense_payments_scope_unique');

            $table->foreign(['tenant_id', 'site_id'], 'BIL_expense_payments_site_id_foreign')
                ->references(['tenant_id', 'id'])
                ->on('ORG_sites')
                ->restrictOnDelete();

            $table->foreign(['tenant_id', 'site_id', 'expense_id'], 'BIL_expense_payments_expense_id_foreign')
                ->references(['tenant_id', 'site_id', 'id'])
                ->on('BIL_expenses')
                ->restrictOnDelete();

            $table->foreign(['tenant_id', 'site_id', 'fund_id'], 'BIL_expense_payments_fund_id_foreign')
                ->references(['tenant_id', 'site_id', 'id'])
                ->on('BIL_funds')
                ->restrictOnDelete();

            $table->foreign(['tenant_id', 'site_id', 'bank_transaction_id'], 'BIL_expense_payments_bank_transaction_id_foreign')
                ->references(['tenant_id', 'site_id', 'id'])
                ->on('COL_bank_transactions')
                ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('BIL_expense_payments');
    }
};
