<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $database = DB::getDatabaseName();
        $target = DB::selectOne(
            'SELECT CHARACTER_SET_NAME AS charset, COLLATION_NAME AS collation FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$database, 'agreements', 'doc_type']
        );
        $current = DB::selectOne(
            'SELECT CHARACTER_SET_NAME AS charset, COLLATION_NAME AS collation FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$database, 'document_types', 'code']
        );

        if (! $target || ! $current) {
            return;
        }

        if (strcasecmp($target->charset, $current->charset) === 0
            && strcasecmp($target->collation, $current->collation) === 0) {
            return;
        }

        if (! preg_match('/^[A-Za-z0-9_]+$/', $target->charset)
            || ! preg_match('/^[A-Za-z0-9_]+$/', $target->collation)) {
            return;
        }

        DB::statement("ALTER TABLE `document_types` CONVERT TO CHARACTER SET {$target->charset} COLLATE {$target->collation}");
    }

    public function down(): void
    {
    }
};
