<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The columns of each table that name a user.
     */
    private const array REFERENCES = [
        'DOC_documents' => ['uploaded_by'],
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach (self::REFERENCES as $table => $columns) {
            Schema::table($table, function (Blueprint $blueprint) use ($table, $columns) {
                foreach ($columns as $column) {
                    $blueprint->foreign(['tenant_id', $column], "{$table}_{$column}_foreign")
                        ->references(['tenant_id', 'id'])
                        ->on('users')
                        ->restrictOnDelete();
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (self::REFERENCES as $table => $columns) {
            Schema::table($table, function (Blueprint $blueprint) use ($table, $columns) {
                foreach ($columns as $column) {
                    // SQLite finds the key by its columns, and PostgreSQL by its name.
                    $blueprint->dropForeign(['tenant_id', $column])->index("{$table}_{$column}_foreign");
                }
            });
        }
    }
};
