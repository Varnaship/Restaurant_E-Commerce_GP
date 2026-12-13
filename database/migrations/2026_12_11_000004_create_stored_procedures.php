<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Create the 5 MySQL stored procedures required by Assignment 31.
     */
    public function up(): void
    {
        $sqlPath = database_path('sql/stored_procedures.sql');
        $rawSql = (string) file_get_contents($sqlPath);

        // Strip CLI-only DELIMITER directives and split blocks on "$$"
        $normalized = preg_replace('/^\s*DELIMITER\s+\S+\s*$/mi', '', $rawSql);
        $blocks = array_filter(array_map('trim', explode('$$', (string) $normalized)));

        foreach ($blocks as $block) {
            if ($block === '' || $block === ';') {
                continue;
            }

            // First block contains DROP PROCEDURE statements separated by ";"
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
     * Drop the stored procedures on rollback.
     */
    public function down(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS `sp_upsert_product`');
        DB::unprepared('DROP PROCEDURE IF EXISTS `sp_checkout_create_order`');
        DB::unprepared('DROP PROCEDURE IF EXISTS `sp_transition_order_status`');
        DB::unprepared('DROP PROCEDURE IF EXISTS `sp_cancel_and_archive_order`');
        DB::unprepared('DROP PROCEDURE IF EXISTS `sp_report_sales_by_category_period`');
    }
};
