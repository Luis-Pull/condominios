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
        Schema::create('BIL_budget_lines', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 63)->default(tenant('id'));
            $table->unsignedBigInteger('site_id');
            $table->unsignedBigInteger('budget_id');
            $table->unsignedBigInteger('expense_category_id');
            $table->tinyInteger('month');
            $table->decimal('amount', 14, 2);
            $table->timestamps();

            $table->unique(['tenant_id', 'site_id', 'budget_id', 'expense_category_id', 'month'], 'BIL_budget_lines_key_unique');
            $table->unique(['tenant_id', 'site_id', 'id'], 'BIL_budget_lines_scope_unique');

            $table->foreign(['tenant_id', 'site_id'], 'BIL_budget_lines_site_id_foreign')
                ->references(['tenant_id', 'id'])
                ->on('ORG_sites')
                ->restrictOnDelete();

            $table->foreign(['tenant_id', 'site_id', 'budget_id'], 'BIL_budget_lines_budget_id_foreign')
                ->references(['tenant_id', 'site_id', 'id'])
                ->on('BIL_budgets')
                ->restrictOnDelete();

            $table->foreign(['tenant_id', 'expense_category_id'], 'BIL_budget_lines_expense_category_id_foreign')
                ->references(['tenant_id', 'id'])
                ->on('BIL_expense_categories')
                ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('BIL_budget_lines');
    }
};
