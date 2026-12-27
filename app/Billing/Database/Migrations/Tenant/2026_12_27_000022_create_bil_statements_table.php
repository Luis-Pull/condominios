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
        Schema::create('BIL_statements', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 63)->default(tenant('id'));
            $table->unsignedBigInteger('site_id');
            $table->unsignedBigInteger('period_id');
            $table->unsignedBigInteger('unit_id');
            $table->string('status');
            $table->decimal('period_amount', 14, 2);
            // What the unit owed when it was issued. Negative: a balance in its favor.
            $table->decimal('previous_balance', 14, 2);
            $table->decimal('total_due', 14, 2);
            $table->decimal('paid_amount', 14, 2);
            $table->date('due_on');
            $table->timestamp('issued_at')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'site_id', 'period_id', 'unit_id'], 'BIL_statements_key_unique');
            $table->unique(['tenant_id', 'site_id', 'id'], 'BIL_statements_scope_unique');

            $table->foreign(['tenant_id', 'site_id'], 'BIL_statements_site_id_foreign')
                ->references(['tenant_id', 'id'])
                ->on('ORG_sites')
                ->restrictOnDelete();

            $table->foreign(['tenant_id', 'site_id', 'period_id'], 'BIL_statements_period_id_foreign')
                ->references(['tenant_id', 'site_id', 'id'])
                ->on('BIL_periods')
                ->restrictOnDelete();

            $table->foreign(['tenant_id', 'site_id', 'unit_id'], 'BIL_statements_unit_id_foreign')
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
        Schema::dropIfExists('BIL_statements');
    }
};
