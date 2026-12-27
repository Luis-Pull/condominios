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
        Schema::create('COL_payment_agreement_installments', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 63)->default(tenant('id'));
            $table->unsignedBigInteger('site_id');
            $table->unsignedBigInteger('payment_agreement_id');
            $table->smallInteger('installment_no');
            $table->date('due_on');
            $table->decimal('amount', 14, 2);
            $table->decimal('paid_amount', 14, 2);
            $table->timestamps();

            $table->unique(['tenant_id', 'site_id', 'payment_agreement_id', 'installment_no'], 'COL_payment_agreement_installments_key_unique');
            $table->unique(['tenant_id', 'site_id', 'id'], 'COL_payment_agreement_installments_scope_unique');

            $table->foreign(['tenant_id', 'site_id'], 'COL_payment_agreement_installments_site_id_foreign')
                ->references(['tenant_id', 'id'])
                ->on('ORG_sites')
                ->restrictOnDelete();

            $table->foreign(['tenant_id', 'site_id', 'payment_agreement_id'], 'COL_payment_agreement_installments_payment_agreement_id_foreign')
                ->references(['tenant_id', 'site_id', 'id'])
                ->on('COL_payment_agreements')
                ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('COL_payment_agreement_installments');
    }
};
