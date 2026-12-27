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
        Schema::create('COL_receipts', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 63)->default(tenant('id'));
            $table->unsignedBigInteger('site_id');
            $table->string('number');
            $table->unsignedBigInteger('payment_id');
            $table->unsignedBigInteger('unit_id');
            $table->decimal('amount', 14, 2);
            // What the unit owed after the payment.
            $table->decimal('balance_after', 14, 2);
            $table->timestamp('issued_at');
            $table->timestamp('voided_at')->nullable();
            $table->string('void_reason')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'site_id', 'number'], 'COL_receipts_key_unique');
            $table->unique(['tenant_id', 'site_id', 'id'], 'COL_receipts_scope_unique');
            $table->unique(['tenant_id', 'payment_id', 'unit_id'], 'COL_receipts_payment_id_unit_id_unique');

            $table->foreign(['tenant_id', 'site_id'], 'COL_receipts_site_id_foreign')
                ->references(['tenant_id', 'id'])
                ->on('ORG_sites')
                ->restrictOnDelete();

            $table->foreign(['tenant_id', 'site_id', 'payment_id'], 'COL_receipts_payment_id_foreign')
                ->references(['tenant_id', 'site_id', 'id'])
                ->on('COL_payments')
                ->restrictOnDelete();

            $table->foreign(['tenant_id', 'site_id', 'unit_id'], 'COL_receipts_unit_id_foreign')
                ->references(['tenant_id', 'site_id', 'id'])
                ->on('REG_units')
                ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('COL_receipts');
    }
};
