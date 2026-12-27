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
        Schema::create('BIL_statement_lines', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 63)->default(tenant('id'));
            $table->unsignedBigInteger('site_id');
            $table->unsignedBigInteger('statement_id');
            $table->smallInteger('line_no');
            $table->unsignedBigInteger('expense_id')->nullable();
            $table->unsignedBigInteger('expense_category_id')->nullable();
            $table->unsignedBigInteger('fund_id');
            $table->string('type');
            $table->string('description');
            $table->decimal('base_amount', 14, 2)->nullable();
            // A copy of the one that was applied, because the one of the unit can change later.
            $table->decimal('coefficient', 9, 6)->nullable();
            $table->decimal('amount', 14, 2);
            $table->decimal('rounding_adjustment', 8, 2);
            $table->timestamps();

            $table->unique(['tenant_id', 'site_id', 'statement_id', 'line_no'], 'BIL_statement_lines_key_unique');
            $table->unique(['tenant_id', 'site_id', 'id'], 'BIL_statement_lines_scope_unique');

            $table->foreign(['tenant_id', 'site_id'], 'BIL_statement_lines_site_id_foreign')
                ->references(['tenant_id', 'id'])
                ->on('ORG_sites')
                ->restrictOnDelete();

            $table->foreign(['tenant_id', 'site_id', 'statement_id'], 'BIL_statement_lines_statement_id_foreign')
                ->references(['tenant_id', 'site_id', 'id'])
                ->on('BIL_statements')
                ->restrictOnDelete();

            $table->foreign(['tenant_id', 'site_id', 'expense_id'], 'BIL_statement_lines_expense_id_foreign')
                ->references(['tenant_id', 'site_id', 'id'])
                ->on('BIL_expenses')
                ->restrictOnDelete();

            $table->foreign(['tenant_id', 'expense_category_id'], 'BIL_statement_lines_expense_category_id_foreign')
                ->references(['tenant_id', 'id'])
                ->on('BIL_expense_categories')
                ->restrictOnDelete();

            $table->foreign(['tenant_id', 'site_id', 'fund_id'], 'BIL_statement_lines_fund_id_foreign')
                ->references(['tenant_id', 'site_id', 'id'])
                ->on('BIL_funds')
                ->restrictOnDelete();
        });

        // Blueprint does not declare a partial index. An expense has one line at most in a statement.
        DB::statement('CREATE UNIQUE INDEX "BIL_statement_lines_statement_id_expense_id_unique" ON "BIL_statement_lines" ("tenant_id", "statement_id", "expense_id") WHERE "expense_id" IS NOT NULL');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('BIL_statement_lines');
    }
};
