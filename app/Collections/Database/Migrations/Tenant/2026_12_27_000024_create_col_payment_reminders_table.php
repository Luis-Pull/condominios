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
        Schema::create('COL_payment_reminders', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 63)->default(tenant('id'));
            $table->unsignedBigInteger('site_id');
            $table->unsignedBigInteger('unit_id');
            $table->integer('reminder_no');
            $table->unsignedBigInteger('person_id');
            // What was owed when it was sent.
            $table->decimal('overdue_amount', 14, 2);
            $table->date('oldest_due_on');
            $table->string('channel');
            $table->string('status');
            $table->string('error')->nullable();
            $table->timestamp('sent_at')->nullable();
            // No foreign key: the users are not in the database of the tenant.
            $table->unsignedBigInteger('created_by');
            $table->timestamps();

            $table->unique(['tenant_id', 'site_id', 'unit_id', 'reminder_no'], 'COL_payment_reminders_key_unique');
            $table->unique(['tenant_id', 'site_id', 'id'], 'COL_payment_reminders_scope_unique');

            $table->foreign(['tenant_id', 'site_id'], 'COL_payment_reminders_site_id_foreign')
                ->references(['tenant_id', 'id'])
                ->on('ORG_sites')
                ->restrictOnDelete();

            $table->foreign(['tenant_id', 'site_id', 'unit_id'], 'COL_payment_reminders_unit_id_foreign')
                ->references(['tenant_id', 'site_id', 'id'])
                ->on('REG_units')
                ->restrictOnDelete();

            $table->foreign(['tenant_id', 'person_id'], 'COL_payment_reminders_person_id_foreign')
                ->references(['tenant_id', 'id'])
                ->on('REG_people')
                ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('COL_payment_reminders');
    }
};
