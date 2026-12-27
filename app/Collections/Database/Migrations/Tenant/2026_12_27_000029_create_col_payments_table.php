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
        Schema::create('COL_payments', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 63)->default(tenant('id'));
            $table->unsignedBigInteger('site_id');
            // Null: it is not known yet which unit pays.
            $table->unsignedBigInteger('unit_id')->nullable();
            $table->unsignedBigInteger('person_id')->nullable();
            $table->unsignedBigInteger('bank_transaction_id')->nullable();
            $table->decimal('amount', 14, 2);
            $table->date('paid_on');
            $table->string('method');
            $table->string('reference')->nullable();
            $table->string('status');
            // No foreign key: the users are not in the database of the tenant.
            $table->unsignedBigInteger('reported_by')->nullable();
            $table->timestamp('reported_at')->nullable();
            $table->unsignedBigInteger('confirmed_by')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->string('rejection_reason')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'site_id', 'id'], 'COL_payments_key_unique');

            $table->foreign(['tenant_id', 'site_id'], 'COL_payments_site_id_foreign')
                ->references(['tenant_id', 'id'])
                ->on('ORG_sites')
                ->restrictOnDelete();

            $table->foreign(['tenant_id', 'site_id', 'unit_id'], 'COL_payments_unit_id_foreign')
                ->references(['tenant_id', 'site_id', 'id'])
                ->on('REG_units')
                ->restrictOnDelete();

            $table->foreign(['tenant_id', 'person_id'], 'COL_payments_person_id_foreign')
                ->references(['tenant_id', 'id'])
                ->on('REG_people')
                ->restrictOnDelete();

            $table->foreign(['tenant_id', 'site_id', 'bank_transaction_id'], 'COL_payments_bank_transaction_id_foreign')
                ->references(['tenant_id', 'site_id', 'id'])
                ->on('COL_bank_transactions')
                ->restrictOnDelete();
        });

        // Blueprint does not declare a partial index. A bank transaction credits one payment at most.
        DB::statement('CREATE UNIQUE INDEX "COL_payments_bank_transaction_id_unique" ON "COL_payments" ("tenant_id", "bank_transaction_id") WHERE "bank_transaction_id" IS NOT NULL');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('COL_payments');
    }
};
