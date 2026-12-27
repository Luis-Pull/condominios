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
        Schema::create('COL_bank_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 63)->default(tenant('id'));
            $table->unsignedBigInteger('site_id');
            $table->string('bank_name');
            $table->string('account_number');
            $table->char('currency', 3);
            $table->string('statement_format');
            $table->boolean('is_active');
            $table->timestamps();

            $table->unique(['tenant_id', 'site_id', 'id'], 'COL_bank_accounts_key_unique');
            $table->unique(['tenant_id', 'site_id', 'bank_name', 'account_number'], 'COL_bank_accounts_site_id_bank_name_account_number_unique');

            $table->foreign(['tenant_id', 'site_id'], 'COL_bank_accounts_site_id_foreign')
                ->references(['tenant_id', 'id'])
                ->on('ORG_sites')
                ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('COL_bank_accounts');
    }
};
