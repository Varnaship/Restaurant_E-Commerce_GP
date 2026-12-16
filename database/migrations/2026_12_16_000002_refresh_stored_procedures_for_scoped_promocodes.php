<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Refresh MySQL stored procedures from database/sql/stored_procedures.sql
     * so sp_checkout_create_order enforces product and category promo scopes.
     */
    public function up(): void
    {
        $sqlPath = database_path('sql/stored_procedures.sql');
        $rawSql = (string) file_get_contents($sqlPath);

        $normalized = preg_replace('/^\s*DELIMITER\s+\S+\s*$/mi', '', $rawSql);
        $blocks = array_filter(array_map('trim', explode('$$', (string) $normalized)));

        foreach ($blocks as $block) {
            if ($block === '' || $block === ';') {
                continue;
            }

            if (! str_contains(strtoupper($block), 'CREATE PROCEDURE')) {
                foreach (array_filter(array_map('trim', explode(';', $block))) as $stmt) {
                    if ($stmt !== '' && ! str_starts_with($stmt, '--')) {
                        DB::unprepared($stmt);
                    }
                }

                continue;
            }

            DB::unprepared($block);
        }
    }

    /**
     * Reverse is a no-op since procedure definitions live in stored_procedures.sql.
     */
    public function down(): void
    {
        //
    }
};
