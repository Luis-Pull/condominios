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
        Schema::create('COL_bank_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 63)->default(tenant('id'));
            $table->unsignedBigInteger('site_id');
            $table->unsignedBigInteger('bank_account_id');
            // It identifies the row in its account, so two statements whose dates overlap do not repeat it.
            $table->char('fingerprint', 64);
            $table->unsignedBigInteger('bank_statement_import_id');
            $table->date('posted_on');
            // Positive: it enters the account.
            $table->decimal('amount', 14, 2);
            $table->string('reference')->nullable();
            $table->string('description')->nullable();
            $table->string('counterparty_name')->nullable();
            $table->string('counterparty_account')->nullable();
            $table->string('status');
            $table->json('raw');
            $table->timestamps();

            $table->unique(['tenant_id', 'site_id', 'bank_account_id', 'fingerprint'], 'COL_bank_transactions_key_unique');
            $table->unique(['tenant_id', 'site_id', 'id'], 'COL_bank_transactions_scope_unique');

            $table->foreign(['tenant_id', 'site_id'], 'COL_bank_transactions_site_id_foreign')
                ->references(['tenant_id', 'id'])
                ->on('ORG_sites')
                ->restrictOnDelete();

            $table->foreign(['tenant_id', 'site_id', 'bank_account_id'], 'COL_bank_transactions_bank_account_id_foreign')
                ->references(['tenant_id', 'site_id', 'id'])
                ->on('COL_bank_accounts')
                ->restrictOnDelete();

            $table->foreign(['tenant_id', 'site_id', 'bank_statement_import_id'], 'COL_bank_transactions_bank_statement_import_id_foreign')
                ->references(['tenant_id', 'site_id', 'id'])
                ->on('COL_bank_statement_imports')
                ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('COL_bank_transactions');
    }
};
