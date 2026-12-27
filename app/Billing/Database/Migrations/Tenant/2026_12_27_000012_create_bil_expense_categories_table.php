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
        Schema::create('BIL_expense_categories', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 63)->default(tenant('id'));
            $table->string('name');
            $table->string('accounting_code')->nullable();
            $table->boolean('is_active');
            $table->timestamps();

            $table->unique(['tenant_id', 'id'], 'BIL_expense_categories_key_unique');
            $table->unique(['tenant_id', 'name'], 'BIL_expense_categories_name_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('BIL_expense_categories');
    }
};
