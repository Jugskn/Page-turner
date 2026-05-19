<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Optional RANGE partitioning by publication_year (MySQL/MariaDB only).
     * Disabled by default — set ENABLE_BOOK_PARTITIONING=true to apply.
     * Existing rows are not modified when partitioning is off.
     */
    public function up(): void
    {
        if (! filter_var(env('ENABLE_BOOK_PARTITIONING', false), FILTER_VALIDATE_BOOLEAN)) {
            return;
        }

        if (! in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        DB::unprepared('
            ALTER TABLE books
            PARTITION BY RANGE (publication_year) (
                PARTITION p_before_2000 VALUES LESS THAN (2000),
                PARTITION p_2000_2009 VALUES LESS THAN (2010),
                PARTITION p_2010_2019 VALUES LESS THAN (2020),
                PARTITION p_2020_2029 VALUES LESS THAN (2030),
                PARTITION p_future VALUES LESS THAN MAXVALUE
            )
        ');
    }

    public function down(): void
    {
        if (! filter_var(env('ENABLE_BOOK_PARTITIONING', false), FILTER_VALIDATE_BOOLEAN)) {
            return;
        }

        if (! in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        DB::unprepared('ALTER TABLE books REMOVE PARTITIONING');
    }
};
