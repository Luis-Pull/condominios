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
        Schema::create('BIL_periods', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 63)->default(tenant('id'));
            $table->unsignedBigInteger('site_id');
            $table->smallInteger('year');
            $table->tinyInteger('month');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->date('due_on');
            $table->string('status');
            $table->timestamp('issued_at')->nullable();
            // No foreign key: the users are not in the database of the tenant.
            $table->unsignedBigInteger('issued_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->unsignedBigInteger('closed_by')->nullable();
            $table->timestamp('published_at')->nullable();
            // The totals that were published when the period was closed.
            $table->json('closing_snapshot')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'site_id', 'year', 'month'], 'BIL_periods_key_unique');
            $table->unique(['tenant_id', 'site_id', 'id'], 'BIL_periods_scope_unique');

            $table->foreign(['tenant_id', 'site_id'], 'BIL_periods_site_id_foreign')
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
        Schema::dropIfExists('BIL_periods');
    }
};
