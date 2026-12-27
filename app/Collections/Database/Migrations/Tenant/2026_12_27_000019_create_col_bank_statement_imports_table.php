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
        Schema::create('COL_bank_statement_imports', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 63)->default(tenant('id'));
            $table->unsignedBigInteger('site_id');
            $table->unsignedBigInteger('bank_account_id');
            // The same file is not imported twice in an account.
            $table->char('file_hash', 64);
            $table->string('file_name');
            $table->date('period_from')->nullable();
            $table->date('period_to')->nullable();
            $table->integer('rows_total');
            $table->integer('rows_imported');
            $table->integer('rows_duplicated');
            // No foreign key: the users are not in the database of the tenant.
            $table->unsignedBigInteger('imported_by');
            $table->timestamps();

            $table->unique(['tenant_id', 'site_id', 'bank_account_id', 'file_hash'], 'COL_bank_statement_imports_key_unique');
            $table->unique(['tenant_id', 'site_id', 'id'], 'COL_bank_statement_imports_scope_unique');

            $table->foreign(['tenant_id', 'site_id'], 'COL_bank_statement_imports_site_id_foreign')
                ->references(['tenant_id', 'id'])
                ->on('ORG_sites')
                ->restrictOnDelete();

            $table->foreign(['tenant_id', 'site_id', 'bank_account_id'], 'COL_bank_statement_imports_bank_account_id_foreign')
                ->references(['tenant_id', 'site_id', 'id'])
                ->on('COL_bank_accounts')
                ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('COL_bank_statement_imports');
    }
};
